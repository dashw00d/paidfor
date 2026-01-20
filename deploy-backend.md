# Laravel Backend Deployment (Coolify)

Deploy the Laravel API backend to a VPS running Coolify.

## Prerequisites

- VPS with 2+ vCPU, 4GB+ RAM (Hetzner, DigitalOcean, etc.)
- Coolify installed: `curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash`
- Domain pointed to your server IP

---

## Step 1: Create Application in Coolify

1. **Projects** → **New Project** → Name it (e.g., `paidfor`)
2. **New Resource** → **Application**
3. Connect GitHub repo or use Public Repository URL
4. **Build Pack**: Nixpacks
5. **Base Directory**: `backend`
6. **Port**: `80` (nginx inside container)

---

## Step 2: Environment Variables

Set these in Coolify under **Environment Variables**:

### Required

```env
APP_NAME="Your App Name"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_php_artisan_key:generate
APP_DEBUG=false
APP_URL=https://api.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=your-mysql-host
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_user
DB_PASSWORD=your_password

REDIS_CLIENT=phpredis
REDIS_HOST=your-redis-host
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379

SESSION_DRIVER=database
CACHE_STORE=redis
QUEUE_CONNECTION=redis

BCRYPT_ROUNDS=12
```

### Session Cookies (Important for proxied setups)

```env
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=.yourdomain.com
```

---

## Step 3: Database Setup

### Option A: Coolify-managed MySQL

1. **New Resource** → **Database** → **MySQL**
2. Note the connection details
3. Set `DB_HOST` to the container name (e.g., `mysql`)

### Option B: External Database

Use your existing MySQL/PostgreSQL and set the `DB_*` variables accordingly.

### Migrating from SQLite

If you have existing SQLite data:

1. Upload SQLite file to container:
   ```bash
   # In Coolify terminal
   curl -L -A "Mozilla/5.0" -o /app/database/database.sqlite "https://your-url/database.sqlite"
   ```

2. Run migration command:
   ```bash
   php artisan db:migrate-sqlite --fresh
   ```

---

## Step 4: Persistent Storage

In Coolify: **Application** → **Storages**, add:

| Source (Host) | Destination (Container) | Purpose |
|---------------|------------------------|---------|
| `/data/app/storage` | `/app/storage` | Logs, cache, uploads |
| `/data/app/database` | `/app/database` | SQLite (if using) |

---

## Step 5: Domain & SSL

1. **Application** → **Settings** → **Domains**
2. Add your domain (e.g., `api.yourdomain.com`)
3. Enable **Auto-generate SSL**

### DNS

```
A    api    YOUR_SERVER_IP
```

---

## Critical Configuration Files

### nixpacks.toml

The build configuration in `backend/nixpacks.toml`:

```toml
[phases.setup]
nixPkgs = [
    "php83",
    "php83Extensions.pdo",
    "php83Extensions.pdo_mysql",
    "php83Extensions.pdo_sqlite",
    "php83Extensions.mbstring",
    "php83Extensions.xml",
    "php83Extensions.curl",
    "php83Extensions.zip",
    "php83Extensions.gd",
    "php83Extensions.bcmath",
    "php83Extensions.intl",
    "php83Extensions.tokenizer",
    "php83Extensions.fileinfo",
    "php83Extensions.pcntl",
    "php83Extensions.redis",
    "nodejs_20",
    "nginx"
]

[phases.install]
cmds = [
    "composer install --no-dev --optimize-autoloader --no-interaction",
    "npm ci",
    "npm run build"
]

[start]
cmd = "chmod +x deploy/start.sh && deploy/start.sh"
```

### nginx.conf

The nginx config in `backend/deploy/nginx.conf` must include:

```nginx
# Livewire routes (BEFORE the catch-all)
# ^~ gives priority over regex matching
location ^~ /livewire {
    try_files $uri $uri/ /index.php?$query_string;
}

# Laravel catch-all
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

**Why?** Livewire 3 serves JS dynamically via PHP. Without explicit priority, requests to `/livewire/livewire.js` may not reach PHP-FPM.

### bootstrap/app.php

Must trust proxies for Coolify/Cloudflare:

```php
->withMiddleware(function (Middleware $middleware): void {
    // Trust all proxies (Coolify, Cloudflare, etc.)
    $middleware->trustProxies(at: '*');

    // ... other middleware
})
```

**Why?** Behind reverse proxies, Laravel doesn't know requests are HTTPS. This breaks session cookies and causes 403 errors after login.

### start.sh

The startup script in `backend/deploy/start.sh`:

```bash
#!/bin/bash
set -e

cd /app

# Storage directories
mkdir -p storage/framework/{sessions,views,cache}
mkdir -p storage/logs
mkdir -p bootstrap/cache

# Permissions
chmod -R 775 storage bootstrap/cache

# Laravel caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:cache-components || true

# Migrations
php artisan migrate --force

# Start services
php-fpm &
nginx -g 'daemon off;'
```

---

## Troubleshooting

### Livewire 404

**Symptom**: `GET /livewire/livewire.js` returns 404

**Cause**: Nginx not routing Livewire requests to PHP

**Fix**: Add explicit `/livewire` location block in nginx.conf (see above)

### 403 After Login (Filament)

**Symptom**: Login succeeds, then redirects to 403 Forbidden

**Cause**: Laravel doesn't know it's behind HTTPS proxy, session cookies fail

**Fix**: Add `trustProxies(at: '*')` in bootstrap/app.php (see above)

### 500 Errors

```bash
# Check Laravel logs
docker exec -it CONTAINER tail -f storage/logs/laravel.log

# Clear caches
docker exec -it CONTAINER php artisan cache:clear
docker exec -it CONTAINER php artisan config:clear

# Fix permissions
docker exec -it CONTAINER chmod -R 775 storage bootstrap/cache
```

### Database Connection Failed

```bash
# Test connection
docker exec -it CONTAINER php artisan tinker
>>> DB::connection()->getPdo();
```

Check:
- `DB_HOST` is correct (container name or IP)
- MySQL container is running
- Credentials are correct
- Network connectivity between containers

### Build Fails

1. Check Coolify build logs
2. Verify `nixpacks.toml` has all required PHP extensions
3. Check `composer.json` for dependency issues
4. Ensure `npm` commands work (`package.json` exists)

### CSRF Token Mismatch (419)

- Check `SESSION_DOMAIN` matches your domain
- Ensure `SESSION_SECURE_COOKIE=true` when using HTTPS
- Verify trusted proxies are configured

---

## Initial Setup After First Deploy

```bash
# Enter container terminal in Coolify, or:
docker exec -it CONTAINER_NAME bash

# Run migrations
php artisan migrate --force

# Create admin user
php artisan make:filament-user
# Or if you have a custom command:
php artisan admin:create

# Clear caches
php artisan optimize:clear
php artisan optimize
```

---

## Deployment Workflow

### Automatic (Recommended)

1. Push to `main` branch
2. Coolify auto-deploys via webhook

### Manual

1. In Coolify: **Application** → **Deployments** → **Deploy**

### Post-Deploy Commands

Coolify runs `start.sh` which handles migrations and caches. For manual operations:

```bash
php artisan migrate --force
php artisan optimize
php artisan horizon:terminate  # If using Horizon
```

---

## Queue Workers

### Simple (Database Queue)

Add to Coolify **Workers**:
```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

### Production (Horizon + Redis)

Add systemd service or Coolify worker:
```bash
php artisan horizon
```

---

## Scheduled Tasks

In Coolify **Scheduled Tasks**:

```bash
* * * * * cd /app && php artisan schedule:run >> /dev/null 2>&1
```

---

## Health Check

Configure in Coolify:
- **Path**: `/up`
- **Interval**: 30 seconds
- **Timeout**: 5 seconds

---

## Logs

```bash
# Docker/Coolify logs
docker logs -f CONTAINER_NAME

# Laravel logs
docker exec -it CONTAINER_NAME tail -f storage/logs/laravel.log

# Nginx access log
docker exec -it CONTAINER_NAME tail -f /var/log/nginx/access.log
```

---

## Security Checklist

- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` is set and unique
- [ ] HTTPS enabled with valid SSL
- [ ] Database credentials are strong
- [ ] `.env` not in version control
- [ ] Admin panel has strong passwords
- [ ] Redis password set if exposed
- [ ] Trusted proxies configured
