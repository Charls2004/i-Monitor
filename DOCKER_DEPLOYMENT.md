# i-Monitor: Docker deployment on Hostinger KVM 2

This runs Laravel PHP-FPM, an internal Nginx, queue worker, scheduler, and MySQL
in Docker. Nginx on the VPS handles the public domain and Let's Encrypt HTTPS.
The container port is bound only to `127.0.0.1:8080`, so visitors cannot bypass
HTTPS by opening port 8080.

Replace `YOUR_DOMAIN`, `VPS_IP`, and `REPOSITORY_URL` below. Docker Hub is
optional: this guide builds directly from the private repository on the VPS.

## 0. Security before deployment

- Rotate any Gemini key or password that appeared in chat, screenshots, Git, or
  a shared `.env`.
- Never commit `.env`, SQL dumps, uploads, or backups.
- Use a new long admin password and two different random MySQL passwords.
- Use Ubuntu 24.04 on the VPS and a domain such as `monitor.example.com`.

## 1. DNS and VPS firewall

Create an `A` record for `YOUR_DOMAIN` pointing to `VPS_IP`. Verify from your PC:

```bash
nslookup YOUR_DOMAIN
```

In Hostinger's VPS firewall allow inbound TCP 22, 80, and 443 only. Do not open
3306 or 8080.

Connect using the credentials shown in hPanel:

```bash
ssh root@VPS_IP
apt update && apt full-upgrade -y
timedatectl set-timezone Asia/Manila
adduser deploy
usermod -aG sudo deploy
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw enable
```

Add your public SSH key to `/home/deploy/.ssh/authorized_keys`. Keep the root
session open and verify a second terminal can run:

```bash
ssh deploy@VPS_IP
sudo whoami
```

## 2. Install Docker, Nginx, and Certbot

Run as `deploy`:

```bash
sudo apt update
sudo apt install -y ca-certificates curl git nginx certbot python3-certbot-nginx
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo \"$VERSION_CODENAME\") stable" | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker deploy
sudo systemctl enable --now docker nginx
```

Log out and back in, then verify:

```bash
docker version
docker compose version
```

Only trusted administrators should join the `docker` group; it effectively has
root-level control.

## 3. Clone the project

Use a read-only deploy key for a private Git repository. Never place a Git token
in the clone URL.

```bash
sudo mkdir -p /opt/i-monitor
sudo chown deploy:deploy /opt/i-monitor
git clone REPOSITORY_URL /opt/i-monitor
cd /opt/i-monitor
git switch main
ls Dockerfile compose.yaml docker/php/entrypoint.sh docker/nginx/default.conf
```

## 4. Production `.env`

```bash
cd /opt/i-monitor
cp .env.example .env
chmod 600 .env
nano .env
```

Set at least the following. Generate separate passwords with
`openssl rand -base64 32`. Avoid special dotenv parsing surprises by quoting
values containing spaces, `#`, or `$`.

```dotenv
APP_NAME="i-Monitor"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://YOUR_DOMAIN
APP_HTTP_PORT=8080
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=imonitor_db
DB_USERNAME=imonitor_app
DB_PASSWORD=NEW_LONG_DATABASE_PASSWORD
DOCKER_DB_ROOT_PASSWORD=DIFFERENT_LONG_ROOT_PASSWORD

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=YOUR_SMTP_HOST
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=YOUR_SMTP_USERNAME
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_FROM_ADDRESS=YOUR_VERIFIED_SENDER
MAIL_FROM_NAME="i-Monitor"

OCR_ENABLED=true
GEMINI_API_KEY=YOUR_NEW_GEMINI_KEY
GEMINI_OCR_MODEL=gemini-3.5-flash-lite
GEMINI_OCR_FALLBACK_MODEL=gemini-3.5-flash

INITIAL_ADMIN_EMAIL=YOUR_ADMIN_EMAIL
INITIAL_ADMIN_PASSWORD=NEW_LONG_ADMIN_PASSWORD
```

Use a real SMTP provider; `MAIL_MAILER=log` does not deliver password emails.
Never prefix a secret with `VITE_` because Vite values can reach browsers.

## 5. Build and initialize

```bash
cd /opt/i-monitor
docker compose build --pull
docker compose up -d
docker compose ps
```

Wait until `app` and `db` are healthy. Troubleshoot with
`docker compose logs --tail=150 app db`. For a fresh database, run:

```bash
docker compose exec --user www-data app php artisan key:generate --force
docker compose exec --user www-data app php artisan migrate --force
docker compose exec --user www-data app php artisan db:seed --force
docker compose exec --user www-data app php artisan optimize
curl -I http://127.0.0.1:8080/up
```

Run `db:seed` only once on a new database. Remove `INITIAL_ADMIN_EMAIL` and
`INITIAL_ADMIN_PASSWORD` from `.env`, then refresh cached configuration:

```bash
nano .env
docker compose exec --user www-data app php artisan optimize:clear
docker compose exec --user www-data app php artisan optimize
```

Never run `key:generate` again for this installation. Changing `APP_KEY` can
invalidate sessions and encrypted data.

## 6. Public Nginx reverse proxy

Create `/etc/nginx/sites-available/i-monitor`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name YOUR_DOMAIN;
    client_max_body_size 20M;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_set_header X-Forwarded-Port $server_port;
        proxy_read_timeout 180s;
        proxy_send_timeout 180s;
    }
}
```

Enable it:

```bash
sudo ln -s /etc/nginx/sites-available/i-monitor /etc/nginx/sites-enabled/i-monitor
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
curl -I http://YOUR_DOMAIN/up
```

## 7. HTTPS

After DNS and HTTP work:

```bash
sudo certbot --nginx -d YOUR_DOMAIN
sudo certbot renew --dry-run
curl -I https://YOUR_DOMAIN/up
```

Choose the HTTP-to-HTTPS redirect. The last command should return HTTP 200.

## 8. Verify production

```bash
cd /opt/i-monitor
docker compose ps
docker compose exec --user www-data app php artisan about
docker compose exec --user www-data app php artisan migrate:status
docker compose exec --user www-data app php artisan schedule:list
docker compose logs --tail=100
sudo ss -lntp
curl -I https://YOUR_DOMAIN/.env
curl -I https://YOUR_DOMAIN/.git/config
```

The sensitive paths must return 403 or 404. Port 8080 must show as
`127.0.0.1:8080`, and MySQL must not be public. Log in, change the initial admin
password, and smoke-test uploads, SMTP password reset, reports, role access, and
OCR using non-sensitive sample data.

## 9. Deploy updates

Take a database backup and Hostinger snapshot first:

```bash
cd /opt/i-monitor
git pull --ff-only
docker compose build --pull
docker compose up -d
docker compose exec --user www-data app php artisan migrate --force
docker compose exec --user www-data app php artisan optimize
docker compose exec --user www-data app php artisan queue:restart
docker compose ps
curl -f https://YOUR_DOMAIN/up
```

Named volumes survive normal replacement. Never run `docker compose down -v`
unless you intentionally want to delete the database and application storage.

## 10. Backups

```bash
mkdir -p /opt/i-monitor-backups
chmod 700 /opt/i-monitor-backups
cd /opt/i-monitor
set -a
. ./.env
set +a
docker compose exec -T db mysqldump -u root -p"$DOCKER_DB_ROOT_PASSWORD" --single-transaction --routines --triggers "$DB_DATABASE" > /opt/i-monitor-backups/imonitor-$(date +%F-%H%M).sql
chmod 600 /opt/i-monitor-backups/*.sql
```

Also back up the named volume mounted at `/var/www/html/storage`; it contains
uploaded files. The SQL dump alone is not a complete backup. Enable Hostinger
backups, keep an encrypted offsite copy, and test restoration periodically.

## Troubleshooting

```bash
docker compose ps
docker compose logs -f --tail=150
docker compose logs --tail=150 web app queue scheduler db
docker compose exec --user www-data app php artisan optimize:clear
docker compose exec --user www-data app php artisan about
docker compose restart web app queue scheduler
sudo nginx -t
sudo tail -n 100 /var/log/nginx/error.log
```

- **502:** inspect the `web` and `app` container logs.
- **500:** inspect app logs, database health, `.env`, and storage permissions.
- **419/login loop:** verify the exact HTTPS `APP_URL`, secure cookie setting,
  then run `optimize:clear` followed by `optimize`.
- **Vite manifest missing:** rebuild the images with `docker compose build --no-cache`.
- **OCR failure:** check the rotated key, API quota, outbound HTTPS, and timeouts.
