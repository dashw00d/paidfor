# Shill Detector Deployment Guide

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                    MAIN VPS (Coolify)                       │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │   Laravel   │  │    Astro    │  │   PostgreSQL/MySQL  │  │
│  │   Backend   │  │   Frontend  │  │      + Redis        │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
│         │                                    │              │
│         └──────────── Queue ─────────────────┘              │
│                   (non-scraper jobs)                        │
└─────────────────────────────────────────────────────────────┘
                            │
                            │ API calls
                            ▼
┌─────────────────────────────────────────────────────────────┐
│              MERCENARY VPS (Vultr - Disposable)             │
│  ┌─────────────────────────────────────────────────────┐    │
│  │              Queue Worker (scraper queue)           │    │
│  │                     + yt-dlp                        │    │
│  └─────────────────────────────────────────────────────┘    │
│         Burn & replace when rate-limited/blocked            │
└─────────────────────────────────────────────────────────────┘
```

---

## Part 1: Main VPS Setup (Coolify)

### 1.1 Prerequisites

- VPS with 2+ GB RAM, 2+ CPU cores (recommend 4GB for production)
- Ubuntu 22.04 LTS
- Domain pointing to VPS IP (e.g., `shilldetector.com`)
- Coolify installed: https://coolify.io/docs/installation

### 1.2 Create Projects in Coolify

#### Backend (Laravel)

1. **New Resource** → **Public Repository**
2. Repository: `your-repo-url`
3. Branch: `main`
4. Build Pack: **Nixpacks** (auto-detects Laravel)
5. Base Directory: `/backend`
6. Port: `8000`

**Environment Variables:**
```env
APP_NAME="Shill Detector"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key:generate
APP_DEBUG=false
APP_URL=https://api.shilldetector.com

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=your-db-host
DB_PORT=5432
DB_DATABASE=shill_detector
DB_USERNAME=shill_detector
DB_PASSWORD=SECURE_PASSWORD_HERE

REDIS_HOST=your-redis-host
REDIS_PASSWORD=null
REDIS_PORT=6379

QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis

# Scraper config
SCRAPER_QUEUE_NAME=scraper
YTDLP_PATH=/usr/local/bin/yt-dlp

# B2B API (optional)
API_RATE_LIMIT_PER_MINUTE=60
```

**Build Command (Nixpacks):**
```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

**Start Command:**
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Or use **Dockerfile** for more control:
```dockerfile
FROM php:8.2-fpm

# Install extensions
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
```

#### Frontend (Astro)

1. **New Resource** → **Public Repository**
2. Build Pack: **Nixpacks**
3. Base Directory: `/frontend`
4. Port: `4321`

**Environment Variables:**
```env
PUBLIC_API_URL=https://api.shilldetector.com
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

### 1.3 Database Setup

In Coolify, create a **PostgreSQL** or **MySQL** resource:

1. **New Resource** → **Database** → **PostgreSQL**
2. Note the connection details
3. Update backend environment variables

Run migrations after first deploy:
```bash
# SSH into Coolify server or use Coolify's terminal
cd /path/to/backend
php artisan migrate --force
```

### 1.4 Redis Setup

1. **New Resource** → **Database** → **Redis**
2. Note connection details
3. Update backend environment variables

### 1.5 Laravel Horizon (Queue Dashboard)

Horizon provides a beautiful dashboard for monitoring queues across all servers.

**The Magic:** The dashboard lives on the **Main VPS only** (`paidfor.net/horizon`), but it sees workers from **all servers** because they all report to the same Redis.

#### Understanding the Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    MAIN VPS (paidfor.net)                       │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │                    Redis Server                          │    │
│  │         (The Central Brain - stores all job data)        │    │
│  └─────────────────────────────────────────────────────────┘    │
│         │                              │                        │
│         ▼                              ▼                        │
│  ┌─────────────────┐           ┌─────────────────┐              │
│  │ Horizon Master  │           │ Horizon Web UI  │              │
│  │ (runs workers)  │           │ /horizon route  │              │
│  │ main-supervisor │           │ (sees all!)     │              │
│  │ forensics-super │           └─────────────────┘              │
│  └─────────────────┘                                            │
└─────────────────────────────────────────────────────────────────┘
                              │
                              │ Redis connection (remote)
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│              VULTR VPS (vultr-scraper-01)                       │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │              Horizon Master (scraper only)               │    │
│  │                  scraper-supervisor                      │    │
│  │                                                          │    │
│  │  Reports heartbeat to Main VPS Redis → appears on UI!    │    │
│  └─────────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
```

When you visit `paidfor.net/horizon`, you'll see:
- `paidfor-main-01` with `main-supervisor` and `forensics-supervisor`
- `vultr-scraper-01` with `scraper-supervisor` (the ghost worker!)

#### On the Main VPS

**Environment Variables:**
```env
# Unique identifier for this Horizon instance
HORIZON_NAME=paidfor-main-01

# Emails allowed to access /horizon (comma-separated)
HORIZON_ADMIN_EMAILS=admin@paidfor.net,you@example.com

# Queue connection must be Redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=your-redis-password
```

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

# Check status
systemctl status horizon
```

**Deployment Hook (restart Horizon after deploy):**
```bash
php artisan horizon:terminate
# Horizon will gracefully restart via systemd
```

#### On the Mercenary VPS (Vultr)

**Environment Variables:**
```env
# Identifies this worker in the Horizon dashboard
HORIZON_NAME=vultr-scraper-01

# Connect to Main VPS Redis (not localhost!)
REDIS_HOST=YOUR_MAIN_VPS_IP
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379
QUEUE_CONNECTION=redis
```

**Horizon Daemon (systemd):**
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

```bash
systemctl enable horizon
systemctl start horizon
```

**Note:** The mercenary doesn't serve the web UI - it just runs `php artisan horizon` which spawns the `scraper-supervisor` workers. All job data flows through Redis to the Main VPS.

#### Horizon Commands

```bash
# Start Horizon (foreground - for testing)
php artisan horizon

# Gracefully terminate all workers
php artisan horizon:terminate

# Pause all workers
php artisan horizon:pause

# Resume paused workers
php artisan horizon:continue

# Check Horizon status
php artisan horizon:status

# Take metrics snapshot (run via cron every 5 min)
php artisan horizon:snapshot
```

#### Add to Scheduler

In `routes/console.php` or scheduler:
```php
Schedule::command('horizon:snapshot')->everyFiveMinutes();
```

### 1.6 Queue Worker (Legacy - Without Horizon)

If you prefer not to use Horizon, you can run queue workers directly:

Create a **worker** service in Coolify:

**Start Command:**
```bash
php artisan queue:work redis --queue=default,forensics --sleep=3 --tries=3 --max-jobs=1000 --timeout=300
```

This handles:
- `CalculateCreatorStatsJob`
- `CalculateForensicsJob`
- `CalculateBrandForensicsJob`
- `ClassifySponsorJob`
- `AnalyzeTranscriptsJob`

### 1.7 Scheduler (Cron)

Add to Coolify's cron or server crontab:

```cron
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

This triggers:
- `CanaryMonitorJob` - hourly
- `UpdateYtDlpJob` - weekly (Sunday 03:00)
- `CalculateCreatorStatsJob` - daily (04:00)
- `CalculateForensicsJob` - daily (04:30)

### 1.8 Domain & SSL

In Coolify, configure domains:

- Backend: `api.shilldetector.com` → Laravel service
- Frontend: `shilldetector.com` → Astro service

Coolify auto-provisions Let's Encrypt SSL.

---

## Part 2: Mercenary VPS Setup (Vultr)

### 2.1 Philosophy

The "mercenary" VPS is disposable infrastructure for scraping:
- Runs only the scraper queue worker
- When blocked/rate-limited, destroy and create new
- Different IP each time
- Minimal setup, fast to provision

### 2.2 Vultr Setup Script

Create this as `setup-mercenary.sh`:

```bash
#!/bin/bash
set -e

echo "=== Mercenary VPS Setup ==="

# Update system
apt-get update && apt-get upgrade -y

# Install PHP 8.2
apt-get install -y software-properties-common
add-apt-repository ppa:ondrej/php -y
apt-get update
apt-get install -y php8.2-cli php8.2-curl php8.2-mbstring php8.2-xml php8.2-zip php8.2-pgsql php8.2-redis

# Install Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install yt-dlp
curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp
chmod a+rx /usr/local/bin/yt-dlp

# Install ffmpeg (for audio extraction if needed)
apt-get install -y ffmpeg

# Clone repo (or use deploy key)
cd /opt
git clone https://github.com/YOUR_REPO/shill-detector.git
cd shill-detector/backend

# Install dependencies
composer install --no-dev --optimize-autoloader

# Create .env
cat > .env << 'EOF'
APP_NAME="Shill Detector Mercenary"
APP_ENV=production
APP_KEY=YOUR_APP_KEY_HERE
APP_DEBUG=false

DB_CONNECTION=pgsql
DB_HOST=YOUR_MAIN_VPS_DB_HOST
DB_PORT=5432
DB_DATABASE=shill_detector
DB_USERNAME=shill_detector
DB_PASSWORD=YOUR_DB_PASSWORD

REDIS_HOST=YOUR_MAIN_VPS_REDIS_HOST
REDIS_PASSWORD=null
REDIS_PORT=6379

QUEUE_CONNECTION=redis
SCRAPER_QUEUE_NAME=scraper
YTDLP_PATH=/usr/local/bin/yt-dlp
EOF

echo "=== Setup Complete ==="
echo "Run: php artisan queue:work redis --queue=scraper --sleep=3 --tries=1 --max-jobs=1000"
```

### 2.3 Running the Scraper Worker

SSH into mercenary VPS:

```bash
cd /opt/shill-detector/backend

# Run with screen/tmux for persistence
screen -S scraper

php artisan queue:work redis --queue=scraper --sleep=5 --tries=1 --max-jobs=1000 --timeout=120

# Detach: Ctrl+A, D
# Reattach: screen -r scraper
```

Or use systemd service:

```bash
# /etc/systemd/system/scraper-worker.service
[Unit]
Description=Shill Detector Scraper Worker
After=network.target

[Service]
User=root
WorkingDirectory=/opt/shill-detector/backend
ExecStart=/usr/bin/php artisan queue:work redis --queue=scraper --sleep=5 --tries=1 --max-jobs=1000 --timeout=120
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
systemctl enable scraper-worker
systemctl start scraper-worker
```

### 2.4 Dispatching Jobs from Main VPS

From your main VPS (via Coolify terminal or SSH):

```bash
cd /path/to/backend

# Dispatch scraping jobs with jitter
php artisan scraper:dispatch --limit=500 --priority --jitter=5

# Check queue status
php artisan queue:monitor scraper
```

### 2.5 Monitoring Mercenary Health

From main VPS, run canary check:

```bash
php artisan canary:check
php artisan health:status
```

If unhealthy:
1. Destroy Vultr VPS
2. Create new VPS
3. Run setup script
4. Resume scraping

### 2.6 Vultr API Automation (Optional)

Automate mercenary rotation with Vultr API:

```bash
#!/bin/bash
# rotate-mercenary.sh

VULTR_API_KEY="your-api-key"
REGION="ewr"  # New Jersey
PLAN="vc2-1c-1gb"  # $5/month
OS_ID="387"  # Ubuntu 22.04
STARTUP_SCRIPT_ID="your-script-id"

# Destroy old instance
OLD_ID=$(cat /tmp/mercenary-id 2>/dev/null || echo "")
if [ -n "$OLD_ID" ]; then
    curl -X DELETE "https://api.vultr.com/v2/instances/$OLD_ID" \
        -H "Authorization: Bearer $VULTR_API_KEY"
    echo "Destroyed old mercenary: $OLD_ID"
fi

# Create new instance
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

## Part 3: Database Considerations

### 3.1 Exposing Database to Mercenary

Your mercenary VPS needs database access. Options:

**Option A: Public IP with Firewall (Simplest)**
1. In Coolify, expose PostgreSQL on public port
2. Firewall to allow only mercenary IP
3. Update firewall when rotating mercenary

**Option B: WireGuard VPN (More Secure)**
1. Install WireGuard on main VPS
2. Each mercenary connects via VPN
3. Database only accessible via VPN IP

**Option C: SSH Tunnel (Simple & Secure)**
```bash
# On mercenary, create tunnel to main VPS
ssh -N -L 5432:localhost:5432 user@main-vps-ip &

# Use localhost:5432 in .env
DB_HOST=127.0.0.1
```

### 3.2 Redis Exposure

Same options as database. Redis should be password-protected:

```bash
# In redis.conf or Coolify Redis config
requirepass YOUR_REDIS_PASSWORD
```

Update mercenary `.env`:
```env
REDIS_PASSWORD=YOUR_REDIS_PASSWORD
```

---

## Part 4: Operations Runbook

### 4.1 Daily Operations

```bash
# Check system health
php artisan health:status

# View backfill progress
php artisan backfill:status

# Dispatch new scraping batch
php artisan scraper:dispatch --limit=1000 --priority --jitter=5
```

### 4.2 Weekly Operations

```bash
# yt-dlp updates automatically on Sunday 03:00
# But manual update if needed:
php artisan ytdlp:update

# Recalculate all stats
php artisan creators:calculate --sync
php artisan forensics:calculate --sync
```

### 4.3 When Scraper Gets Blocked

1. **Check health:**
   ```bash
   php artisan health:status
   ```

2. **If unhealthy, rotate mercenary:**
   ```bash
   ./rotate-mercenary.sh
   # Wait 2-3 minutes for provisioning
   ```

3. **Clear unhealthy flag:**
   ```bash
   php artisan tinker
   >>> Cache::forget('scraper:unhealthy')
   ```

4. **Resume scraping:**
   ```bash
   php artisan scraper:dispatch --limit=500 --jitter=10
   ```

### 4.4 Importing New SponsorBlock Data

```bash
# Download latest SponsorBlock dump
wget https://sponsor.ajay.app/database/sponsorTimes.csv

# Import
php artisan sponsorblock:import sponsorTimes.csv --min-votes=5 --sync

# Or async
php artisan sponsorblock:import sponsorTimes.csv --min-votes=5
```

### 4.5 B2B API Client Management

```bash
php artisan tinker

# Create new API client
>>> $client = App\Models\ApiClient::create([
...     'name' => 'Acme Corp',
...     'email' => 'api@acme.com',
...     'api_key' => App\Models\ApiClient::generateApiKey(),
...     'tier' => 'starter',
...     'allowed_endpoints' => ['competitor-intel', 'brand-safety'],
... ])

>>> $client->api_key
# => "sk_live_abc123..."
```

---

## Part 5: Monitoring & Alerts

### 5.1 Recommended Monitoring

- **Uptime:** UptimeRobot, Pingdom, or self-hosted (Uptime Kuma)
- **Logs:** Coolify built-in logs or ship to Loki/Papertrail
- **Metrics:** Laravel Telescope (dev) or Prometheus + Grafana

### 5.2 Alert Conditions

Set up alerts for:
- `scraper:unhealthy` cache key set (3+ consecutive canary failures)
- Queue backlog > 10,000 jobs
- Error rate > 5% on API endpoints
- Mercenary VPS unreachable

### 5.3 Health Check Endpoint

The app already has `/up` health check. Add to monitoring:

```bash
curl -s https://api.shilldetector.com/up
# Returns 200 OK if healthy
```

---

## Part 6: Backup Strategy

### 6.1 Database Backups

In Coolify or via cron:

```bash
# Daily backup
0 2 * * * pg_dump -h localhost -U shill_detector shill_detector | gzip > /backups/shill_detector_$(date +\%Y\%m\%d).sql.gz

# Keep 7 days
find /backups -name "*.sql.gz" -mtime +7 -delete
```

### 6.2 What to Backup

- **Critical:** Database (PostgreSQL/MySQL)
- **Important:** `.env` files, API keys
- **Optional:** Redis (ephemeral cache, can rebuild)

### 6.3 Offsite Backup

Sync to Vultr Object Storage, Backblaze B2, or S3:

```bash
# Install rclone
# Configure with: rclone config

# Sync backups
rclone sync /backups remote:shill-detector-backups
```

---

## Quick Reference

### Commands Cheat Sheet

```bash
# Horizon (recommended - replaces queue:work)
php artisan horizon              # Start Horizon (foreground)
php artisan horizon:status       # Check if Horizon is running
php artisan horizon:terminate    # Gracefully stop all workers
php artisan horizon:pause        # Pause all workers
php artisan horizon:continue     # Resume paused workers
php artisan horizon:snapshot     # Take metrics snapshot

# Scraping
php artisan scraper:dispatch --limit=1000 --priority --jitter=5
php artisan canary:check
php artisan health:status
php artisan ytdlp:update

# Stats
php artisan creators:calculate --sync
php artisan forensics:calculate --sync
php artisan backfill:status

# Import
php artisan sponsorblock:import FILE --min-votes=5 --sync
php artisan pipeline:run FILE --enrich-limit=100 --priority

# Queues (legacy - use Horizon instead)
php artisan queue:work redis --queue=default --sleep=3 --tries=3
php artisan queue:work redis --queue=scraper --sleep=5 --tries=1
```

### Environment Variables Reference

| Variable | Description | Example |
|----------|-------------|---------|
| `APP_KEY` | Laravel encryption key | `base64:xxx` |
| `DB_HOST` | Database host | `localhost` |
| `REDIS_HOST` | Redis host | `localhost` |
| `QUEUE_CONNECTION` | Queue driver | `redis` |
| `HORIZON_NAME` | Horizon worker identifier | `paidfor-main-01` |
| `HORIZON_ADMIN_EMAILS` | Emails for /horizon access | `admin@paidfor.net` |
| `SCRAPER_QUEUE_NAME` | Scraper queue name | `scraper` |
| `YTDLP_PATH` | Path to yt-dlp binary | `/usr/local/bin/yt-dlp` |

### Port Reference

| Service | Port |
|---------|------|
| Laravel API | 8000 |
| Astro Frontend | 4321 |
| PostgreSQL | 5432 |
| Redis | 6379 |
