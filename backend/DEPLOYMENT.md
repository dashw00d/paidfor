# PaidFor.net Deployment Guide

## Overview

This guide covers deploying the Laravel backend to a Vultr server using Coolify with nixpacks.

## Infrastructure

### Vultr Server Requirements

- **Minimum**: 2 vCPU, 4GB RAM, 80GB NVMe (High Frequency)
- **Recommended**: 4 vCPU, 8GB RAM, 160GB NVMe (for larger datasets)
- **OS**: Ubuntu 22.04 LTS (Coolify will manage Docker)

### Architecture

```
┌─────────────────────────────────────────┐
│              Vultr VPS                  │
│  ┌───────────────────────────────────┐  │
│  │            Coolify                │  │
│  │  ┌─────────────────────────────┐  │  │
│  │  │   Laravel App (nixpacks)    │  │  │
│  │  │   - PHP 8.3                 │  │  │
│  │  │   - Nginx                   │  │  │
│  │  │   - SQLite/MySQL            │  │  │
│  │  └─────────────────────────────┘  │  │
│  │  ┌─────────────────────────────┐  │  │
│  │  │   Redis (optional)          │  │  │
│  │  └─────────────────────────────┘  │  │
│  └───────────────────────────────────┘  │
└─────────────────────────────────────────┘
```

## Coolify Setup

### 1. Install Coolify on Vultr

SSH into your Vultr server and run:

```bash
curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash
```

Access Coolify at `http://YOUR_SERVER_IP:8000` and complete the setup wizard.

### 2. Create New Project

1. Go to **Projects** → **New Project**
2. Name it `paidfor-net`

### 3. Add Application

1. Select your project → **New Resource** → **Application**
2. Choose **GitHub** (connect your repo) or **Public Repository**
3. Repository: `your-username/shill-detector`
4. Branch: `main`
5. Build Pack: **Nixpacks** (auto-detected)

### 4. Configure Build Settings

**Base Directory**: `backend`

**Build Command** (leave empty - nixpacks handles it)

**Start Command** (leave empty - nixpacks handles it)

## Nixpacks Configuration

Create `backend/nixpacks.toml`:

```toml
[phases.setup]
nixPkgs = ["php83", "php83Extensions.pdo", "php83Extensions.pdo_mysql", "php83Extensions.pdo_sqlite", "php83Extensions.mbstring", "php83Extensions.xml", "php83Extensions.curl", "php83Extensions.zip", "php83Extensions.gd", "php83Extensions.bcmath", "php83Extensions.intl", "nodejs_20", "npm"]

[phases.install]
cmds = [
    "composer install --no-dev --optimize-autoloader",
    "npm ci",
    "npm run build"
]

[phases.build]
cmds = [
    "php artisan config:cache",
    "php artisan route:cache",
    "php artisan view:cache",
    "php artisan filament:cache-components"
]

[start]
cmd = "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}"
```

Alternatively, use the built-in Laravel detection by ensuring `composer.json` and `artisan` are present.

## Environment Variables

Configure these in Coolify under **Environment Variables**:

### Required

```env
APP_NAME="PaidFor.net"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key:generate
APP_DEBUG=false
APP_URL=https://your-domain.com

# Database (choose one)
DB_CONNECTION=sqlite
# OR for MySQL:
# DB_CONNECTION=mysql
# DB_HOST=your-mysql-host
# DB_PORT=3306
# DB_DATABASE=paidfor
# DB_USERNAME=paidfor
# DB_PASSWORD=secret

# Session & Cache
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=database

# Filament
FILAMENT_FILESYSTEM_DISK=local
```

### Optional - External Services

```env
# YouTube Data API (for video metadata)
YOUTUBE_API_KEY=your-api-key

# Redis (if using for cache/queue)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## Database Options

### SQLite (Simple, Single Server)

Good for smaller deployments. The database file lives at `database/database.sqlite`.

```env
DB_CONNECTION=sqlite
```

**Pros**: No external service, easy backup (just copy the file)
**Cons**: Limited concurrent writes, harder to scale

### MySQL/MariaDB (Production Scale)

For larger deployments, add a MySQL service in Coolify:

1. **New Resource** → **Database** → **MySQL**
2. Note the connection details
3. Update environment variables

```env
DB_CONNECTION=mysql
DB_HOST=mysql-container-name
DB_PORT=3306
DB_DATABASE=paidfor
DB_USERNAME=root
DB_PASSWORD=generated-password
```

## Storage & Persistence

### Volumes

In Coolify, configure persistent storage:

1. Go to **Application** → **Storages**
2. Add volume mounts:

| Source | Destination | Purpose |
|--------|-------------|---------|
| `/data/paidfor/storage` | `/app/storage` | Logs, cache, uploads |
| `/data/paidfor/database` | `/app/database` | SQLite database |

### File Permissions

The nixpacks build should handle this, but if needed:

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

## Domain & SSL

### Configure Domain in Coolify

1. Go to **Application** → **Settings**
2. Add your domain under **Domains**
3. Enable **Auto-generate SSL** (uses Let's Encrypt)

### DNS Setup

Point your domain to the Vultr server IP:

```
A    @     YOUR_SERVER_IP
A    www   YOUR_SERVER_IP
```

## Deployment Process

### Initial Deployment

1. Push code to your repository
2. Coolify auto-deploys (or click **Deploy** manually)
3. SSH into the container and run initial setup:

```bash
# Enter the container
docker exec -it YOUR_CONTAINER_NAME bash

# Run migrations
php artisan migrate --force

# Create admin user
php artisan admin:create

# Import SponsorBlock data (if applicable)
php artisan import:sponsorblock /path/to/sponsorTimes.csv --min-votes=5
```

### Subsequent Deployments

Push to `main` branch → Coolify auto-deploys with zero-downtime.

## SponsorBlock Data Import

### Option 1: Import Locally, Deploy Database

For SQLite, import on your local machine then deploy the database file:

```bash
# Local machine
php artisan import:sponsorblock storage/temp/sponsorTimes.csv --min-votes=3

# Copy database to server
scp database/database.sqlite user@server:/data/paidfor/database/
```

### Option 2: Import on Server

Transfer the CSV and import directly:

```bash
# Transfer CSV (6GB+)
rsync -avz --progress sponsorTimes.csv user@server:/tmp/

# SSH into container
docker exec -it YOUR_CONTAINER_NAME bash

# Import (takes 30-60 minutes)
php artisan import:sponsorblock /tmp/sponsorTimes.csv --min-votes=3 --chunk-size=10000
```

### Import Options

```bash
php artisan import:sponsorblock FILE [OPTIONS]

Options:
  --min-votes=N       Minimum votes to import (default: 1, recommend: 3-5)
  --chunk-size=N      Batch size for inserts (default: 5000)
  --categories=LIST   Categories to import (default: sponsor)
                      Options: sponsor,selfpromo,interaction,intro,outro
```

## Scheduled Tasks (Cron)

Add to Coolify's **Scheduled Tasks** or server crontab:

```bash
* * * * * cd /app && php artisan schedule:run >> /dev/null 2>&1
```

## Queue Workers

For background jobs, add a worker process in Coolify:

1. **Application** → **Settings** → **General**
2. Add additional process:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Or use Coolify's **Workers** feature.

## Health Checks

Configure in Coolify under **Health Checks**:

- **Path**: `/up` (Laravel's default health endpoint)
- **Interval**: 30 seconds
- **Timeout**: 5 seconds

## Monitoring & Logs

### View Logs

```bash
# Application logs
docker logs -f YOUR_CONTAINER_NAME

# Laravel logs (inside container)
tail -f storage/logs/laravel.log
```

### Coolify Dashboard

Monitor deployments, resource usage, and logs directly in the Coolify UI.

## Backup Strategy

### SQLite Database

```bash
# Daily backup cron
0 2 * * * cp /data/paidfor/database/database.sqlite /backups/database-$(date +\%Y\%m\%d).sqlite

# Sync to object storage (optional)
0 3 * * * rclone copy /backups/ vultr:paidfor-backups/
```

### MySQL Database

```bash
# Daily mysqldump
0 2 * * * docker exec mysql-container mysqldump -u root -p$MYSQL_ROOT_PASSWORD paidfor > /backups/paidfor-$(date +\%Y\%m\%d).sql
```

## Troubleshooting

### Build Fails

1. Check Coolify build logs
2. Ensure `composer.json` and `package.json` are valid
3. Verify PHP extensions in `nixpacks.toml`

### 500 Errors

```bash
# Check Laravel logs
docker exec -it CONTAINER tail -f storage/logs/laravel.log

# Verify permissions
docker exec -it CONTAINER chmod -R 775 storage bootstrap/cache

# Clear caches
docker exec -it CONTAINER php artisan cache:clear
docker exec -it CONTAINER php artisan config:clear
```

### Database Connection Issues

```bash
# Test connection
docker exec -it CONTAINER php artisan tinker
>>> DB::connection()->getPdo();

# Check SQLite file exists and is writable
docker exec -it CONTAINER ls -la database/
```

### Memory Issues During Import

Increase PHP memory limit:

```bash
php -d memory_limit=2G artisan import:sponsorblock ...
```

Or reduce chunk size:

```bash
php artisan import:sponsorblock file.csv --chunk-size=1000
```

## Security Checklist

- [ ] `APP_DEBUG=false` in production
- [ ] `APP_KEY` is set and unique
- [ ] HTTPS enabled with valid SSL
- [ ] Firewall configured (only 80, 443, 22)
- [ ] Database credentials are secure
- [ ] `.env` file is not in version control
- [ ] Admin panel has strong passwords
- [ ] Rate limiting enabled on API routes
