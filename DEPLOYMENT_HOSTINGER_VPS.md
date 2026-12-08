    cd /opt/i-monitor
    set -e

    echo "Checking deployment directory..."
    test -f compose.yaml
    test -f artisan

    echo "Checking Git branch..."
    CURRENT_BRANCH="$(sudo -u deploy git -C /opt/i-monitor branch --show-current)"
    if [ "$CURRENT_BRANCH" != "security-hardening" ]; then
        echo "ERROR: Expected security-hardening branch, found: $CURRENT_BRANCH"
        exit 1
    fi

    echo "Checking for uncommitted server files..."
    if [ -n "$(sudo -u deploy git -C /opt/i-monitor status --porcelain)" ]; then
        echo "ERROR: The server repository contains uncommitted or untracked files:"
        sudo -u deploy git -C /opt/i-monitor status --short
        exit 1
    fi

    echo "Downloading the latest code..."
    sudo -u deploy git -C /opt/i-monitor fetch origin security-hardening

    echo "Saving the current commit for rollback..."
    sudo -u deploy git -C /opt/i-monitor rev-parse HEAD > /root/i-monitor-previous-commit.txt

    echo "Enabling maintenance mode..."
    docker compose exec --user www-data app php artisan down --retry=60

    # If deployment fails, attempt to remove maintenance mode automatically.
    trap 'docker compose exec --user www-data app php artisan up >/dev/null 2>&1 || true' EXIT

    echo "Updating the repository..."
    sudo -u deploy git -C /opt/i-monitor pull --ff-only origin security-hardening

    echo "Building the Docker images..."
    docker compose build

    echo "Starting the updated containers..."
    docker compose up -d --remove-orphans

    # Recreate Nginx after the PHP container so its upstream address cannot remain
    # pinned to the container that was replaced during this deployment.
    echo "Refreshing the web proxy..."
    docker compose up -d --no-deps --force-recreate web

    echo "Applying database migrations..."
    docker compose exec --user www-data app php artisan migrate --force

    echo "Refreshing Laravel caches..."
    docker compose exec --user www-data app php artisan optimize:clear
    docker compose exec --user www-data app php artisan optimize

    echo "Restarting the queue..."
    docker compose exec --user www-data app php artisan queue:restart

    echo "Disabling maintenance mode..."
    docker compose exec --user www-data app php artisan up

    trap - EXIT

    echo "Checking containers..."
    docker compose ps

    echo "Checking the deployed commit..."
    sudo -u deploy git -C /opt/i-monitor log -1 --oneline

    echo "Checking the website..."
    curl --fail --retry 10 --retry-delay 3 --retry-all-errors https://i-monitor.tech/up

    echo
    echo "DEPLOYMENT COMPLETED SUCCESSFULLY"

ssh root@187.77.138.127

