# i-Monitor deployment guide — Hostinger VPS KVM 2

This guide deploys i-Monitor on a **Hostinger KVM 2 VPS** using:

- Ubuntu 24.04 LTS (plain OS)
- Nginx
- PHP 8.3-FPM
- MySQL 8
- Supervisor for Laravel queue workers
- Cron for Laravel's scheduler
- Certbot / Let's Encrypt for HTTPS

Hostinger currently lists KVM 2 as 2 vCPU, 8 GB RAM, 100 GB storage, and 8 TB bandwidth. This is sufficient for this application. Confirm the current limits in hPanel because plan specifications can change.

## Important assumptions

- Replace every placeholder such as `YOUR_DOMAIN`, `VPS_IP`, and `REPOSITORY_URL` with the real value. Do not type the angle brackets shown in explanatory text.
- Run server commands as the `deploy` user unless the command starts with `sudo`.
- The production application directory in this guide is `/var/www/i-monitor`.
- The Nginx document root must be `/var/www/i-monitor/public`, never the repository root.
- Do not upload the local `.env` file. Create a new production `.env` directly on the VPS.
- Do not use `composer update` during deployment. Deploy the exact versions in `composer.lock` with `composer install`.
- The dependency-security updates were intentionally deferred. They remain a deployment risk and should be scheduled after launch.

## 1. Prepare the release locally

The security work is on the `security-hardening` branch. Review and merge it before deployment:

```bash
git switch main
git pull --ff-only
git merge --no-ff security-hardening
php artisan test
npm ci
npm run build
test -s public/build/manifest.json || { echo "Vite build failed: public/build/manifest.json is missing"; exit 1; }
git push origin main
```

Expected test baseline at the time this guide was written:

```text
224 tests passed
1104 assertions passed
Vite production build passed
```

Tag the release so rollback has a known target:

```bash
git tag -a v1.0.0-production -m "Initial production deployment"
git push origin v1.0.0-production
```

Do not add `.env`, SQL exports, uploaded documents, logs, `vendor`, or `node_modules` to Git.

## 2. Provision the Hostinger VPS

In hPanel:

1. Open **VPS → your server → OS & Panel**.
2. Install **Ubuntu 24.04 plain**.
3. Record the VPS IPv4 address.
4. Add your SSH public key under the VPS SSH settings.
5. Under **Security → Firewall**, allow only:
   - TCP 22 from your own public IP when possible
   - TCP 80 from anywhere
   - TCP 443 from anywhere
6. Do **not** expose MySQL port 3306, Redis, Supervisor, or PHP-FPM to the internet.
7. Enable Hostinger automated backups if available.

Changing the Hostinger OS template erases the VPS. Only do this on a new server or after confirming backups.

## 3. Point the domain to the VPS

Create DNS records at the provider that manages your DNS:

| Type | Name | Value |
|---|---|---|
| A | `@` | `VPS_IP` |
| A | `www` | `VPS_IP` |

Remove conflicting `@` or `www` A/AAAA/CNAME records first. DNS propagation may take up to 24 hours.

Verify from your computer:

```bash
nslookup YOUR_DOMAIN
nslookup www.YOUR_DOMAIN
```

Both should return the VPS IP before requesting the TLS certificate.

## 4. Connect and create a deployment user

Connect initially as root using the command shown in Hostinger:

```bash
ssh root@VPS_IP
```

Update the OS and set the server timezone:

```bash
apt update
apt full-upgrade -y
timedatectl set-timezone Asia/Manila
reboot
```

Reconnect, then create a non-root account:

```bash
adduser deploy
usermod -aG sudo,www-data deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
```

Add your public SSH key to `/home/deploy/.ssh/authorized_keys`, then set permissions:

```bash
chown deploy:deploy /home/deploy/.ssh/authorized_keys
chmod 600 /home/deploy/.ssh/authorized_keys
```

Open a second terminal and verify this works before disabling root/password login:

```bash
ssh deploy@VPS_IP
sudo whoami
```

The final command should print `root`.

After key login is verified, create `/etc/ssh/sshd_config.d/99-i-monitor-hardening.conf` with:

```text
PermitRootLogin no
PasswordAuthentication no
PubkeyAuthentication yes
```

Validate and reload SSH without closing your working session:

```bash
sudo sshd -t
sudo systemctl reload ssh
```

If `sshd -t` reports an error, fix it before reloading SSH.

## 5. Configure the OS firewall

Hostinger's managed firewall protects traffic before it reaches the VPS. UFW provides a second layer:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
sudo ufw status verbose
```

Always allow SSH before enabling UFW or you may lock yourself out.

Optional brute-force protection:

```bash
sudo apt install -y fail2ban
sudo systemctl enable --now fail2ban
```

## 6. Install Nginx, MySQL, PHP, and system packages

Ubuntu 24.04 provides PHP 8.3, which satisfies Laravel 12's PHP 8.2+ requirement. i-Monitor also needs GD and ZIP for spreadsheet and QR functionality.

```bash
sudo apt install -y \
  nginx mysql-server git unzip curl ca-certificates supervisor snapd \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-curl php8.3-xml \
  php8.3-mbstring php8.3-zip php8.3-gd php8.3-bcmath \
  php8.3-intl php8.3-opcache
```

Enable the services:

```bash
sudo systemctl enable --now nginx mysql php8.3-fpm supervisor
sudo systemctl status nginx mysql php8.3-fpm supervisor --no-pager
```

Confirm PHP and required extensions:

```bash
php -v
php -m | grep -Ei 'curl|dom|fileinfo|gd|mbstring|mysql|openssl|pdo|xml|zip'
```

### Recommended PHP production settings

Edit both `/etc/php/8.3/fpm/php.ini` and `/etc/php/8.3/cli/php.ini` where applicable:

```ini
expose_php = Off
memory_limit = 512M
upload_max_filesize = 12M
post_max_size = 16M
max_execution_time = 180
max_input_time = 180
```

The 12 MB upload limit covers the application's current 10 MB maximum upload plus request overhead. The 180-second timeout covers the configured 120-second OCR request.

Restart PHP-FPM after changes:

```bash
sudo systemctl restart php8.3-fpm
```

## 7. Install Composer safely

Use Composer's verified installer process:

```bash
cd /tmp
EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"
if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
  echo 'ERROR: Invalid Composer installer checksum' >&2
  rm composer-setup.php
  exit 1
fi
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
composer --version
```

## 8. Install Node.js for the Vite build

Install nvm as `deploy`, not root:

```bash
cd /home/deploy
git clone https://github.com/nvm-sh/nvm.git .nvm
cd .nvm
git checkout v0.41.0
. ./nvm.sh
nvm install --lts
nvm alias default 'lts/*'
node --version
npm --version
```

Add this to `/home/deploy/.bashrc`:

```bash
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"
[ -s "$NVM_DIR/bash_completion" ] && . "$NVM_DIR/bash_completion"
```

Open a new SSH session and confirm `node --version` still works.

## 9. Secure MySQL and create the application database

Run the interactive hardening tool:

```bash
sudo mysql_secure_installation
```

Keep MySQL local-only. Check `/etc/mysql/mysql.conf.d/mysqld.cnf` contains:

```ini
bind-address = 127.0.0.1
```

Restart and confirm it is not listening publicly:

```bash
sudo systemctl restart mysql
sudo ss -lntp | grep 3306
```

Open MySQL:

```bash
sudo mysql
```

Create a database-scoped application account. `IDENTIFIED BY RANDOM PASSWORD` lets MySQL generate the password instead of placing one in shell history:

```sql
CREATE DATABASE imonitor_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'imonitor_app'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT ALL PRIVILEGES ON imonitor_db.* TO 'imonitor_app'@'localhost';
SHOW GRANTS FOR 'imonitor_app'@'localhost';
EXIT;
```

Copy the generated password into a password manager. The user is restricted to `localhost` and the `imonitor_db` database; never use MySQL `root` in Laravel.

## 10. Clone i-Monitor

Create the application directory:

```bash
sudo mkdir -p /var/www/i-monitor
sudo chown deploy:www-data /var/www/i-monitor
sudo chmod 2750 /var/www/i-monitor
```

Clone the repository:

```bash
git clone --branch main REPOSITORY_URL /var/www/i-monitor
cd /var/www/i-monitor
git status
git log -1 --oneline
```

For a private repository, use a read-only deploy key. Do not embed a Git access token in the repository URL or save one in shell history.

Install locked PHP and JavaScript dependencies, then build assets:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
test -s public/build/manifest.json || { echo "Vite build failed: public/build/manifest.json is missing"; exit 1; }
```

Do not run `composer update` or `npm update` during deployment. `public/build` is intentionally not committed, so the manifest check is mandatory on every fresh clone and deployment. Do not continue to migration or cache commands if it fails.

## 11. Create the production environment file

Create it from the safe template:

```bash
cd /var/www/i-monitor
cp .env.example .env
chmod 600 .env
nano .env
```

Use this checklist. Insert real secrets only on the VPS:

```dotenv
APP_NAME="i-Monitor"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_DOMAIN

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=imonitor_db
DB_USERNAME=imonitor_app
DB_PASSWORD=THE_RANDOM_MYSQL_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=YOUR_SMTP_HOST
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=YOUR_SMTP_USERNAME
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_FROM_ADDRESS=YOUR_VERIFIED_FROM_ADDRESS
MAIL_FROM_NAME="i-Monitor"

OCR_ENABLED=true
OCR_TIMEOUT=120
OCR_CLEANUP_DAYS=7
GEMINI_API_KEY=YOUR_SERVER_SIDE_GEMINI_KEY
GEMINI_OCR_MODEL=gemini-3.5-flash-lite
GEMINI_OCR_FALLBACK_MODEL=gemini-3.5-flash

REMINDER_EXPIRY_WINDOW_DAYS=30
```

Rules:

- Never prefix a secret with `VITE_`; Vite variables can be exposed to browsers.
- Use a real SMTP provider. `MAIL_MAILER=log` does not send password emails.
- Never commit this file.
- Do not reuse the database, SMTP, Gemini, or administrator passwords.

Generate the application key once:

```bash
php artisan key:generate --force
```

Never regenerate `APP_KEY` on later deployments. Changing it invalidates encrypted cookies, sessions, and any data encrypted by Laravel.

## 12. Set safe ownership and permissions

```bash
cd /var/www/i-monitor
sudo chown -R deploy:www-data /var/www/i-monitor
sudo find /var/www/i-monitor -type d -exec chmod 750 {} \;
sudo find /var/www/i-monitor -type f -exec chmod 640 {} \;
sudo chmod 600 .env
sudo find storage bootstrap/cache -type d -exec chmod 2770 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 660 {} \;
```

Never use `chmod -R 777`.

i-Monitor serves approved public files through Laravel's `/storage` route. Its filesystem configuration deliberately has no symbolic links, so **do not run `php artisan storage:link`**.

## 13. Choose the database migration path

### Option A — fresh production database

Run migrations:

```bash
php artisan migrate --force
```

To create the first administrator, temporarily add strong values to `.env`:

```dotenv
INITIAL_ADMIN_EMAIL=YOUR_ADMIN_EMAIL
INITIAL_ADMIN_PASSWORD=A_LONG_UNIQUE_RANDOM_PASSWORD
```

Run the seeder exactly once:

```bash
php artisan db:seed --force
```

Then remove both `INITIAL_ADMIN_*` values from `.env`. Do not run this seeder against an existing production database unless you intend to replace the configured administrator password.

### Option B — migrate the existing local database

1. Stop writes to the old application.
2. Create a fresh database backup using `mysqldump --single-transaction`.
3. Transfer it over SSH/SFTP; never place it in the repository or Nginx public directory.
4. Import it into `imonitor_db`.
5. Run `php artisan migrate --force` to apply only migrations not yet present.
6. Do not run `db:seed`.
7. Start with an empty `sessions` table if using a new `APP_KEY`; old sessions cannot be trusted or decrypted.

Example import, with the password requested interactively:

```bash
mysql -u imonitor_app -p imonitor_db < /home/deploy/imonitor-import.sql
cd /var/www/i-monitor
php artisan migrate:status
php artisan migrate --force
```

Delete the transferred plaintext dump after confirming the application and backups. Keep the authoritative backup encrypted and outside the web root.

## 14. Cache Laravel for production

The route cache has been verified against this project.

```bash
cd /var/www/i-monitor
php artisan optimize:clear
php artisan optimize
php artisan schedule:list
```

Laravel's `optimize` caches configuration, events, routes, and views. After it runs, changing `.env` has no effect until you run `php artisan optimize:clear` and `php artisan optimize` again.

## 15. Configure Nginx

Create `/etc/nginx/sites-available/i-monitor`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name YOUR_DOMAIN www.YOUR_DOMAIN;

    root /var/www/i-monitor/public;
    index index.php;
    charset utf-8;
    server_tokens off;
    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTPS $https if_not_empty;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 180s;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable it and disable the default site:

```bash
sudo ln -s /etc/nginx/sites-available/i-monitor /etc/nginx/sites-enabled/i-monitor
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

If the default-site symlink does not exist, skip its removal. Never reload Nginx when `nginx -t` reports an error.

## 16. Enable HTTPS with Certbot

Install the officially recommended Certbot snap:

```bash
sudo apt remove -y certbot
sudo snap install --classic certbot
sudo ln -s /snap/bin/certbot /usr/local/bin/certbot
```

Request the certificate after DNS points to the VPS and port 80 works:

```bash
sudo certbot --nginx -d YOUR_DOMAIN -d www.YOUR_DOMAIN
```

Choose the HTTPS redirect when prompted. Test renewal:

```bash
sudo certbot renew --dry-run
systemctl list-timers | grep -i certbot
```

Then verify:

```bash
curl -I https://YOUR_DOMAIN/up
curl -I https://YOUR_DOMAIN/login
```

The `/up` endpoint should return HTTP 200. HTTPS responses should include i-Monitor's security headers.

## 17. Configure the Laravel scheduler

i-Monitor schedules:

- `check:expirations` daily
- `ocr:cleanup` daily at 02:30 Asia/Manila time

Edit the deploy user's crontab:

```bash
sudo crontab -u deploy -e
```

Add exactly one scheduler entry:

```cron
* * * * * cd /var/www/i-monitor && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Verify:

```bash
sudo crontab -u deploy -l
cd /var/www/i-monitor
php artisan schedule:list
```

## 18. Configure the queue worker

The current application can perform most work synchronously, but `QUEUE_CONNECTION=database` is configured and the jobs tables exist. Keeping one worker running makes future queued mail/jobs safe.

Create `/etc/supervisor/conf.d/i-monitor-worker.conf`:

```ini
[program:i-monitor-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/i-monitor/artisan queue:work database --sleep=3 --tries=3 --timeout=180 --max-time=3600
directory=/var/www/i-monitor
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=deploy
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/i-monitor/storage/logs/queue-worker.log
stopwaitsecs=3600
```

Load it:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

After every code deployment, run `php artisan queue:restart` so the worker loads the new code.

### Rotate application and worker logs

Create `/etc/logrotate.d/i-monitor`:

```text
/var/www/i-monitor/storage/logs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    copytruncate
    su deploy www-data
}
```

Validate the configuration without forcing a rotation:

```bash
sudo logrotate --debug /etc/logrotate.d/i-monitor
```

## 19. First production verification

### Server checks

```bash
cd /var/www/i-monitor
php artisan about
php artisan migrate:status
php artisan schedule:list
composer check-platform-reqs --no-dev
sudo nginx -t
sudo systemctl status nginx php8.3-fpm mysql supervisor --no-pager
sudo supervisorctl status
sudo ss -lntp
```

Only SSH, HTTP, and HTTPS should be publicly reachable. MySQL should listen only on localhost.

### Security checks

From another computer:

```bash
curl -I https://YOUR_DOMAIN/.env
curl -I https://YOUR_DOMAIN/.git/config
curl -I https://YOUR_DOMAIN/storage/documents/test.pdf
curl -I https://YOUR_DOMAIN/vehicle/1
```

Expected results:

- `.env` and `.git/config`: 404 or 403
- sensitive legacy storage path: 404
- unauthenticated vehicle profile: redirect to login

### Application smoke test

1. Log in as administrator.
2. Log out and confirm the session ends.
3. Request a password reset using a controlled account and confirm SMTP delivery.
4. Confirm an expired temporary password is rejected.
5. Create or edit a vehicle.
6. Upload registration and insurance documents.
7. Open those documents as authorized registration staff.
8. Confirm another role receives HTTP 403 for restricted pages.
9. Scan a vehicle QR code while logged in as admin/registration staff.
10. Confirm guests cannot open the vehicle profile or download the QR.
11. Open maintenance details and archived maintenance details.
12. Generate vehicle, registration, insurance, maintenance, expense, and fuel reports.
13. Create and process a fuel withdrawal slip.
14. Test OCR with a non-sensitive sample document.
15. Confirm expiry reminders appear after the scheduled command runs.
16. Submit `<script>alert(1)</script>` in a harmless test text field and verify it displays as text rather than executing.

## 20. Backups

Back up both of these:

- MySQL database `imonitor_db`
- `/var/www/i-monitor/storage/app/private` and `/var/www/i-monitor/storage/app/public`

The database without uploaded files is incomplete; uploaded files without the database are also incomplete.

Recommended strategy:

1. Enable Hostinger automated backups.
2. Take a Hostinger snapshot immediately before a risky deployment.
3. Keep an additional encrypted off-server backup using a tool such as restic.
4. Regularly test restoration on a separate server.

Hostinger states that VPS backups and snapshots are not encrypted at rest. Because i-Monitor stores vehicle and document data, do not rely on snapshots as the only backup; use an encrypted offsite copy.

Never store backups under `/var/www/i-monitor/public`, in Git, or in an internet-accessible bucket.

## 21. Repeatable update procedure

Before each deployment:

1. Run the full test suite locally or in CI.
2. Review dependency advisories.
3. Back up the database and uploaded files.
4. Take a temporary VPS snapshot for high-risk releases.

On the server:

```bash
cd /var/www/i-monitor
php artisan down --retry=60
git fetch origin
git switch main
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
test -s public/build/manifest.json || { echo "Vite build failed: public/build/manifest.json is missing"; exit 1; }
php artisan migrate --force
php artisan optimize
php artisan queue:restart
sudo systemctl reload php8.3-fpm
php artisan up
curl -f https://YOUR_DOMAIN/up
```

If any command fails, do not continue blindly. Keep the application in maintenance mode, inspect the error, and restore the previous release or snapshot if necessary.

## 22. Rollback procedure

Code rollback does not automatically undo database migrations.

1. Put the app in maintenance mode.
2. Restore the database backup if the release changed schema or data incompatibly.
3. Check out the previously tested Git tag.
4. Reinstall locked dependencies and rebuild assets.
5. Re-cache Laravel and restart workers.
6. Bring the app up and run the smoke test.

```bash
cd /var/www/i-monitor
php artisan down --retry=60
git fetch --tags
git checkout v1.0.0-production
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
test -s public/build/manifest.json || { echo "Vite build failed: public/build/manifest.json is missing"; exit 1; }
php artisan optimize
php artisan queue:restart
sudo systemctl reload php8.3-fpm
php artisan up
```

Do not run `migrate:rollback` in production unless you have reviewed the exact migration and confirmed that reversing it will not destroy required data.

## 23. Common problems

### HTTP 502 Bad Gateway

```bash
sudo systemctl status php8.3-fpm --no-pager
ls -l /run/php/
sudo tail -n 100 /var/log/nginx/error.log
```

Confirm Nginx uses the PHP socket that actually exists.

### HTTP 500

```bash
cd /var/www/i-monitor
tail -n 100 storage/logs/laravel.log
php artisan optimize:clear
php artisan about --only=environment
```

Do not paste logs publicly; they may contain personal or operational information.

### Permission denied

Reapply only the intended writable-directory permissions:

```bash
cd /var/www/i-monitor
sudo chown -R deploy:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 2770 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 660 {} \;
```

### Vite manifest missing

```bash
cd /var/www/i-monitor
npm ci
npm run build
test -s public/build/manifest.json || { echo "Vite build failed: public/build/manifest.json is missing"; exit 1; }
```

### Login loops or CSRF 419 errors

Confirm:

- `APP_URL` is the exact HTTPS origin.
- `SESSION_SECURE_COOKIE=true`.
- Server and application time are correct.
- HTTPS redirect is active.
- `storage` and `bootstrap/cache` are writable.

Then rebuild config cache:

```bash
php artisan optimize:clear
php artisan optimize
```

### Password email not delivered

- Confirm the SMTP host, port, encryption, username, and password.
- Confirm the from-address is verified by the provider.
- Check `storage/logs/laravel.log` without exposing it publicly.
- Check SPF, DKIM, and DMARC records.
- Do not use PHP `mail()` or open an unauthenticated SMTP relay.

### OCR fails or times out

- Confirm `GEMINI_API_KEY` exists only in the server `.env`.
- Confirm outbound HTTPS is allowed.
- Confirm PHP and Nginx timeouts are at least 180 seconds.
- Test with a small non-sensitive document.
- Review API quotas without copying document contents into support tickets.

## 24. Remaining accepted risks

These were intentionally deferred and are not fixed by server deployment:

- Composer dependency advisories
- Enforcing Content Security Policy
- Sensitive data remaining in old Git history
- Application-level encryption for plate numbers and personal fields

Rotate any password or credential that ever appeared in the removed seeder, SQL dumps, or Git history. Do not describe the deployed application as fully secure while these risks remain.

## Official references

- [Hostinger VPS plan limits](https://support.hostinger.com/en/articles/6976044-parameters-and-limits-of-hosting-plans-in-hostinger)
- [Hostinger VPS operating systems](https://www.hostinger.com/support/1583571-what-are-the-available-operating-systems-for-vps-at-hostinger/)
- [Hostinger domain-to-VPS DNS guide](https://www.hostinger.com/support/1583227-how-to-point-a-domain-to-your-vps-at-hostinger/)
- [Hostinger managed VPS firewall](https://www.hostinger.com/support/8172641-how-to-use-a-managed-vps-firewall-at-hostinger/)
- [Hostinger public-service hardening](https://www.hostinger.com/support/securing-publicly-accessible-services-on-your-vps/)
- [Hostinger VPS backups and snapshots](https://www.hostinger.com/support/1583232-how-to-back-up-or-restore-a-vps-at-hostinger/)
- [Laravel 12 deployment](https://laravel.com/docs/12.x/deployment)
- [Laravel 12 queues and Supervisor](https://laravel.com/docs/12.x/queues)
- [Laravel 12 task scheduling](https://laravel.com/docs/12.x/scheduling)
- [Certbot Nginx instructions](https://certbot.eff.org/instructions)
- [Composer verified installer](https://getcomposer.org/doc/faqs/how-to-install-composer-programmatically.md)
- [nvm installation](https://github.com/nvm-sh/nvm)
- [MySQL account creation](https://dev.mysql.com/doc/refman/8.0/en/create-user.html)

