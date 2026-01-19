# PaidFor.net Deployment Guide

## Overview

This guide covers deploying PaidFor.net using a "Mission Control vs Mercenary" architecture:
- **Mission Control**: Main VPS (Hetzner/DigitalOcean) with Coolify - hosts the app, database, and Redis
- **Mercenary**: Disposable Vultr VPS for scraping - connects remotely, burns when blocked

## Architecture

### Mission Control vs Mercenary

```
┌─────────────────────────────────────────┐          ┌─────────────────────────────────┐
│  SERVER A: "MISSION CONTROL"            │          │  SERVER B: "THE MERCENARY"      │
│  Hetzner/DigitalOcean + Coolify         │          │  Vultr ($6/mo) - Disposable     │
│                                         │          │                                 │
│  ┌─────────────┐  ┌─────────────────┐   │          │  ┌───────────────────────────┐  │
│  │    Astro    │  │ Laravel+Horizon │   │          │  │  Horizon Worker Only      │  │
│  │  Frontend   │  │ main-supervisor │   │          │  │  - scraper-supervisor     │  │
│  │ paidfor.net │  │ forensics-super │   │          │  │  - yt-dlp                 │  │
│  └─────────────┘  └─────────────────┘   │          │  │  - IPv6 /64 rotation      │  │
│                                         │          │  └───────────────────────────┘  │
│  ┌─────────────────────────────────────┐│          │              │                  │
│  │  MySQL (Port 3306) ◀────────────────┼┼──────────┼──────────────┘ (writes data)   │
│  │  Redis (Port 6379) ◀────────────────┼┼──────────┼──────────────  (gets jobs)     │
│  └─────────────────────────────────────┘│          │                                 │
│                                         │          │                                 │
│  IP: Static (1.1.1.1)                   │          │  IP: Rotating IPv6              │
│  Risk: ZERO                             │          │  Risk: HIGH (disposable)        │
└─────────────────────────────────────────┘          └─────────────────────────────────┘
```

### Data Flow

1. **Job Creation**: You click "Scrape Channel" in Filament → Laravel pushes job to Redis
2. **Job Pickup**: Mercenary's Horizon asks Redis "Got work?" → Downloads job payload
3. **Execution**: Mercenary rotates IPv6, hits YouTube with yt-dlp
4. **Storage**: Mercenary writes results directly to MySQL on Mission Control
5. **Repeat**: Mercenary asks for next job

### Why This Separation?

| If YouTube bans the IP... | Single Server | Mission Control + Mercenary |
|---------------------------|---------------|------------------------------|
| Website goes down? | **YES** ❌ | **NO** ✅ |
| Recovery time | Hours (new server) | 60 seconds (new Vultr) |
| Data at risk? | **YES** | **NO** (safe on Mission Control) |

---

## Part 1: Mission Control Setup (Main VPS)

### 1.1 Server Requirements

**Provider**: Hetzner, DigitalOcean, or similar (NOT Vultr - save that for mercenaries)

- **Minimum**: 2 vCPU, 4GB RAM, 80GB SSD
- **Recommended**: 4 vCPU, 8GB RAM, 160GB NVMe (for larger datasets)
- **OS**: Ubuntu 22.04 LTS

### 1.2 Install Coolify

SSH into your main server:

```bash
curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash
```

Access Coolify at `http://YOUR_SERVER_IP:8000` and complete setup.

### 1.3 Create Application in Coolify

1. **Projects** → **New Project** → Name it `paidfor-net`
2. **New Resource** → **Application**
3. Connect GitHub repo or use Public Repository
4. **Build Pack**: Nixpacks (auto-detected)
5. **Base Directory**: `backend`

### 1.4 Nixpacks Configuration

The `backend/nixpacks.toml` file:

```toml
[phases.setup]
nixPkgs = ["php83", "php83Extensions.pdo", "php83Extensions.pdo_mysql", "php83Extensions.pdo_sqlite", "php83Extensions.mbstring", "php83Extensions.xml", "php83Extensions.curl", "php83Extensions.zip", "php83Extensions.gd", "php83Extensions.bcmath", "php83Extensions.intl", "php83Extensions.tokenizer", "php83Extensions.fileinfo", "php83Extensions.pcntl", "php83Extensions.redis", "nodejs_20", "npm"]

[phases.install]
cmds = [
    "composer install --no-dev --optimize-autoloader --no-interaction",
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

**Note**: `pcntl` and `redis` extensions are required for Laravel Horizon.

### 1.5 Frontend (Astro)

Create a second application in Coolify for the frontend:

1. **New Resource** → **Application**
2. Connect same GitHub repo
3. **Build Pack**: Nixpacks (auto-detected)
4. **Base Directory**: `frontend`
5. **Port**: `4321`

**Environment Variables:**
```env
PUBLIC_API_URL=https://api.paidfor.net/api
```

**Build Command:**
```bash
npm install
npm run build
```

**Start Command:**
```bash
npm run preview -- --host 0.0.0.0 --port 4321
```

**Domain Configuration:**
- Frontend: `paidfor.net` → Astro service (port 4321)
- Backend API: `api.paidfor.net` → Laravel service (port 8080)

---

## Part 2: Environment Variables

Configure in Coolify under **Environment Variables**.

### Core Application

```env
APP_NAME="PaidFor.net"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key:generate
APP_DEBUG=false
APP_URL=https://paidfor.net

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error
BCRYPT_ROUNDS=12
```

### Database

```env
# SQLite (simple, single server)
DB_CONNECTION=sqlite

# MySQL/MariaDB (production scale)
# DB_CONNECTION=mysql
# DB_HOST=mysql-container-name
# DB_PORT=3306
# DB_DATABASE=paidfor
# DB_USERNAME=root
# DB_PASSWORD=your-secure-password
```

### Session, Cache & Queue

```env
# Simple setup (database)
SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

# Production setup (Redis)
# SESSION_DRIVER=redis
# CACHE_STORE=redis
# QUEUE_CONNECTION=redis
```

### Redis

```env
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Horizon Queue Dashboard

```env
HORIZON_NAME=paidfor-main-01
HORIZON_ADMIN_EMAILS=admin@paidfor.net
```

### Scraper Configuration (Ghost Swarm)

```env
# IPv6 Rotation (requires Vultr /64 subnet)
SCRAPER_IPV6_ENABLED=false
SCRAPER_IPV6_PREFIX=2001:19f0:5:xxxx

# Anti-detection
SCRAPER_SLEEP_REQUESTS=1.5
SCRAPER_MIN_SLEEP=2
SCRAPER_MAX_SLEEP=10
SCRAPER_USER_AGENT="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"

# Rate limiting & backoff
SCRAPER_MAX_429S=5
SCRAPER_BACKOFF_MULTIPLIER=2
SCRAPER_INITIAL_BACKOFF=60
SCRAPER_MAX_BACKOFF=3600
SCRAPER_QUEUE=scraper
```

### Vultr API (Auto VPS Rotation)

```env
VULTR_API_KEY=your-vultr-api-key
VULTR_INSTANCE_ID=your-instance-id
VULTR_STARTUP_SCRIPT_ID=your-startup-script-id
VULTR_REGION=ewr
```

### Optional Services

```env
# YouTube Data API
YOUTUBE_API_KEY=your-api-key

# Slack Notifications
SLACK_BOT_USER_OAUTH_TOKEN=xoxb-your-token
SLACK_BOT_USER_DEFAULT_CHANNEL=#alerts

# Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=postmaster@your-domain.com
MAIL_PASSWORD=your-mail-password
MAIL_FROM_ADDRESS=noreply@paidfor.net
MAIL_FROM_NAME="${APP_NAME}"

# AWS S3 Storage
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-bucket
```

---

## Part 3: Database Setup

### SQLite (Simple)

Good for smaller deployments. Database file at `database/database.sqlite`.

**Pros**: No external service, easy backup
**Cons**: Limited concurrent writes

### MySQL/MariaDB (Production)

1. In Coolify: **New Resource** → **Database** → **MySQL**
2. Note connection details
3. Update `DB_*` environment variables

---

## Part 4: Storage & Persistence

### Volumes in Coolify

Go to **Application** → **Storages** and add:

| Source | Destination | Purpose |
|--------|-------------|---------|
| `/data/paidfor/storage` | `/app/storage` | Logs, cache, uploads |
| `/data/paidfor/database` | `/app/database` | SQLite database |

### File Permissions

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

---

## Part 5: Domain & SSL

### Coolify Configuration

1. **Application** → **Settings** → **Domains**
2. Add `paidfor.net`
3. Enable **Auto-generate SSL** (Let's Encrypt)

### DNS Setup

```
A    @     YOUR_SERVER_IP
A    www   YOUR_SERVER_IP
```

---

## Part 6: Queue Workers

### Simple Setup (Database Queue)

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Add to Coolify's **Workers** feature.

### Production Setup (Horizon + Redis)

#### On Main VPS

**Horizon Daemon (systemd):**

```bash
# /etc/systemd/system/horizon.service
[Unit]
Description=PaidFor.net Horizon Queue Manager
After=network.target redis.service

[Service]
User=www-data
WorkingDirectory=/var/www/paidfor/backend
ExecStart=/usr/bin/php artisan horizon
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
systemctl enable horizon
systemctl start horizon
```

**Deployment Hook:**
```bash
php artisan horizon:terminate
# Horizon restarts automatically via systemd
```

#### Horizon Commands

```bash
php artisan horizon              # Start (foreground)
php artisan horizon:status       # Check status
php artisan horizon:terminate    # Graceful stop
php artisan horizon:pause        # Pause workers
php artisan horizon:continue     # Resume workers
php artisan horizon:snapshot     # Take metrics snapshot
```

---

## Part 7: Mercenary VPS (Vultr Scraper)

### Philosophy

The mercenary is a **dumb terminal** on Vultr (~$6/mo):
- No database, no Nginx, no website
- Just runs `php artisan horizon` in a loop
- Uses yt-dlp with IPv6 rotation
- When blocked → destroy → spin up new one in 60 seconds
- Mission Control never notices

### 7.1 Coolify Configuration (Mission Control Side)

**CRITICAL**: You must open ports in Coolify for the mercenary to connect.

#### Open MySQL Port

1. Go to your **MySQL Resource** in Coolify
2. Settings → **Public Port**
3. Map `3306` (Container) → `3306` (Host)

#### Open Redis Port

1. Go to your **Redis Resource** in Coolify
2. Settings → **Public Port**
3. Map `6379` (Container) → `6379` (Host)

#### Firewall (UFW) - CRITICAL

**Do NOT leave these ports open to the world.** Hackers scan for open Redis/MySQL constantly.

SSH into your **Mission Control** server:

```bash
# Deny everyone by default
sudo ufw deny 3306
sudo ufw deny 6379

# Allow ONLY your Vultr mercenary IP
sudo ufw allow from VULTR_MERCENARY_IP to any port 3306
sudo ufw allow from VULTR_MERCENARY_IP to any port 6379

# Reload
sudo ufw reload
```

**When you rotate mercenaries**, update the firewall:
```bash
sudo ufw delete allow from OLD_VULTR_IP to any port 3306
sudo ufw delete allow from OLD_VULTR_IP to any port 6379
sudo ufw allow from NEW_VULTR_IP to any port 3306
sudo ufw allow from NEW_VULTR_IP to any port 6379
```

### 7.2 Vultr Server Setup

**Provider**: Vultr ($6/mo vc2-1c-1gb)
**Region**: New York (ewr) or Silicon Valley (sjc)
**OS**: Ubuntu 22.04 LTS
**Feature**: Enable IPv6 with /64 subnet

### 7.3 Mercenary Setup Script

Save as Vultr Startup Script or run manually after provisioning:

```bash
#!/bin/bash
set -e

echo "=== Mercenary VPS Setup ==="

# Update & install PHP 8.3
apt-get update && apt-get upgrade -y
apt-get install -y software-properties-common
add-apt-repository ppa:ondrej/php -y
apt-get update
apt-get install -y php8.3-cli php8.3-curl php8.3-mbstring php8.3-xml php8.3-zip php8.3-mysql php8.3-redis

# Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# yt-dlp
curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp
chmod a+rx /usr/local/bin/yt-dlp

# ffmpeg
apt-get install -y ffmpeg

# Clone & setup
cd /opt
git clone https://github.com/YOUR_REPO/paidfor.git
cd paidfor/backend
composer install --no-dev --optimize-autoloader

# Create .env (configure with main VPS Redis)
cat > .env << 'EOF'
APP_NAME="PaidFor.net Mercenary"
APP_ENV=production
APP_KEY=YOUR_APP_KEY
APP_DEBUG=false

DB_CONNECTION=mysql
DB_HOST=MAIN_VPS_IP
DB_DATABASE=paidfor
DB_USERNAME=paidfor
DB_PASSWORD=YOUR_DB_PASSWORD

REDIS_HOST=MAIN_VPS_IP
REDIS_PASSWORD=your-redis-password
QUEUE_CONNECTION=redis

HORIZON_NAME=vultr-scraper-01
SCRAPER_IPV6_ENABLED=true
SCRAPER_IPV6_PREFIX=2001:19f0:5:xxxx
SCRAPER_QUEUE=scraper
EOF

echo "=== Setup Complete ==="
```

### 7.4 Mercenary Environment

```env
# Connect to Mission Control
DB_CONNECTION=mysql
DB_HOST=YOUR_MISSION_CONTROL_IP
DB_PORT=3306
DB_DATABASE=paidfor
DB_USERNAME=scraper
DB_PASSWORD=your-db-password

REDIS_HOST=YOUR_MISSION_CONTROL_IP
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379
QUEUE_CONNECTION=redis

# Identify this worker in Horizon dashboard
HORIZON_NAME=vultr-scraper-01

# Scraper settings
SCRAPER_IPV6_ENABLED=true
SCRAPER_IPV6_PREFIX=2001:19f0:5:xxxx
SCRAPER_QUEUE=scraper

# Self-destruct capability (optional)
VULTR_API_KEY=your-key
VULTR_INSTANCE_ID=this-instance-id
```

### 7.5 Mercenary Horizon Service

```bash
# /etc/systemd/system/horizon.service
[Unit]
Description=PaidFor Scraper Worker
After=network.target

[Service]
User=root
WorkingDirectory=/opt/paidfor/backend
ExecStart=/usr/bin/php artisan horizon
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

### 7.6 Vultr API Rotation Script

```bash
#!/bin/bash
# rotate-mercenary.sh

VULTR_API_KEY="your-api-key"
REGION="ewr"
PLAN="vc2-1c-1gb"
OS_ID="387"  # Ubuntu 22.04
STARTUP_SCRIPT_ID="your-script-id"

# Destroy old
OLD_ID=$(cat /tmp/mercenary-id 2>/dev/null || echo "")
if [ -n "$OLD_ID" ]; then
    curl -X DELETE "https://api.vultr.com/v2/instances/$OLD_ID" \
        -H "Authorization: Bearer $VULTR_API_KEY"
fi

# Create new
RESPONSE=$(curl -s -X POST "https://api.vultr.com/v2/instances" \
    -H "Authorization: Bearer $VULTR_API_KEY" \
    -H "Content-Type: application/json" \
    -d "{
        \"region\": \"$REGION\",
        \"plan\": \"$PLAN\",
        \"os_id\": $OS_ID,
        \"script_id\": \"$STARTUP_SCRIPT_ID\",
        \"label\": \"mercenary-$(date +%s)\"
    }")

NEW_ID=$(echo $RESPONSE | jq -r '.instance.id')
echo $NEW_ID > /tmp/mercenary-id
echo "Created new mercenary: $NEW_ID"
```

---

## Part 8: Initial Deployment

### First Deploy

```bash
# Enter container
docker exec -it YOUR_CONTAINER_NAME bash

# Run migrations
php artisan migrate --force

# Create admin user
php artisan admin:create

# Import SponsorBlock data
php artisan import:sponsorblock /path/to/sponsorTimes.csv --min-votes=3
```

### Subsequent Deploys

Push to `main` → Coolify auto-deploys.

---

## Part 9: SponsorBlock Import

### Option 1: Import Locally (Recommended for SQLite)

```bash
# On local machine
php artisan import:sponsorblock storage/temp/sponsorTimes.csv --min-votes=3

# Copy database to server
scp database/database.sqlite user@server:/data/paidfor/database/
```

### Option 2: Import on Server

```bash
# Transfer CSV (6GB+)
rsync -avz --progress sponsorTimes.csv user@server:/tmp/

# SSH into container
docker exec -it YOUR_CONTAINER_NAME bash

# Import (30-60 minutes)
php artisan import:sponsorblock /tmp/sponsorTimes.csv --min-votes=3 --chunk-size=10000
```

### Import Options

| Option | Default | Description |
|--------|---------|-------------|
| `--min-votes` | 1 | Minimum community votes (recommend 3-5) |
| `--chunk-size` | 5000 | Records per batch insert |
| `--categories` | sponsor | sponsor,selfpromo,interaction,intro,outro |

---

## Part 10: Scheduled Tasks

Add to Coolify's **Scheduled Tasks** or crontab:

```bash
* * * * * cd /app && php artisan schedule:run >> /dev/null 2>&1
```

For Horizon metrics:
```bash
*/5 * * * * cd /app && php artisan horizon:snapshot >> /dev/null 2>&1
```

---

## Part 11: Operations Runbook

### Daily Operations

```bash
php artisan health:status
php artisan backfill:status
php artisan scraper:dispatch --limit=1000 --priority --jitter=5
```

### Weekly Operations

```bash
php artisan ytdlp:update
php artisan creators:calculate --sync
php artisan forensics:calculate --sync
```

### When Scraper Gets Blocked

1. Check health:
   ```bash
   php artisan health:status
   ```

2. If unhealthy, rotate mercenary:
   ```bash
   ./rotate-mercenary.sh
   # Wait 2-3 minutes
   ```

3. Clear unhealthy flag:
   ```bash
   php artisan tinker
   >>> Cache::forget('scraper:unhealthy')
   ```

4. Resume scraping:
   ```bash
   php artisan scraper:dispatch --limit=500 --jitter=10
   ```

---

## Part 12: Monitoring & Logs

### View Logs

```bash
# Docker logs
docker logs -f YOUR_CONTAINER_NAME

# Laravel logs (inside container)
tail -f storage/logs/laravel.log
```

### Health Check

Configure in Coolify:
- **Path**: `/up`
- **Interval**: 30 seconds
- **Timeout**: 5 seconds

### Alert Conditions

Set up alerts for:
- `scraper:unhealthy` cache key (3+ canary failures)
- Queue backlog > 10,000 jobs
- Error rate > 5% on API
- Mercenary VPS unreachable

---

## Part 13: Backup Strategy

### SQLite

```bash
# Daily backup
0 2 * * * cp /data/paidfor/database/database.sqlite /backups/database-$(date +\%Y\%m\%d).sqlite

# Sync to object storage
0 3 * * * rclone copy /backups/ vultr:paidfor-backups/
```

### MySQL

```bash
0 2 * * * docker exec mysql-container mysqldump -u root -p$MYSQL_ROOT_PASSWORD paidfor > /backups/paidfor-$(date +\%Y\%m\%d).sql
```

---

## Part 14: Troubleshooting

### Build Fails

1. Check Coolify build logs
2. Verify `composer.json` and `package.json`
3. Check PHP extensions in `nixpacks.toml`

### 500 Errors

```bash
docker exec -it CONTAINER tail -f storage/logs/laravel.log
docker exec -it CONTAINER chmod -R 775 storage bootstrap/cache
docker exec -it CONTAINER php artisan cache:clear
docker exec -it CONTAINER php artisan config:clear
```

### Database Connection Issues

```bash
docker exec -it CONTAINER php artisan tinker
>>> DB::connection()->getPdo();
```

### Memory Issues During Import

```bash
php -d memory_limit=2G artisan import:sponsorblock ...
# Or reduce chunk size
php artisan import:sponsorblock file.csv --chunk-size=1000
```

---

## Security Checklist

- [ ] `APP_DEBUG=false` in production
- [ ] `APP_KEY` is set and unique
- [ ] HTTPS enabled with valid SSL
- [ ] Firewall configured (only 80, 443, 22)
- [ ] Database credentials are secure
- [ ] `.env` not in version control
- [ ] Admin panel has strong passwords
- [ ] Rate limiting enabled on API routes
- [ ] Redis password protected if exposed
