# Vultr Mercenary VPS Deployment

The "mercenary" is a disposable scraper VPS on Vultr that connects to your main server (Mission Control). When YouTube blocks it, destroy and spin up a new one in 60 seconds.

Vultr API Key: BPSKCNK323AWFIBBQZKR3UU7YNUGUA37YYVA

## Architecture

```
┌─────────────────────────────────────┐          ┌─────────────────────────────────┐
│  MISSION CONTROL (Coolify)          │          │  MERCENARY (Vultr $6/mo)        │
│                                     │          │                                 │
│  MySQL ◀──────────────────────────────────────── writes scrape results          │
│  Redis ◀──────────────────────────────────────── pulls jobs from queue          │
│                                     │          │                                 │
│  IP: Static, protected              │          │  IP: Disposable, rotates        │
│  Risk: ZERO                         │          │  Risk: HIGH (who cares)         │
└─────────────────────────────────────┘          └─────────────────────────────────┘
```

## Prerequisites

Before setting up the mercenary, Mission Control must:

1. Have MySQL and Redis running
2. Have ports open for mercenary (see Firewall section)
3. Have a database user for the mercenary

---

## Step 1: Prepare Mission Control

### Open Database Ports in Coolify

1. Go to your **MySQL Resource** → Settings → **Publicly Accessible** or map port `3306`
2. Go to your **Redis Resource** → Settings → **Publicly Accessible** or map port `6379`

### Firewall (CRITICAL)

**Never leave MySQL/Redis open to the world.** SSH into Mission Control:

```bash
# Deny everyone by default
sudo ufw deny 3306
sudo ufw deny 6379

# Allow ONLY your Vultr mercenary IP (update after creating VPS)
sudo ufw allow from VULTR_IP to any port 3306
sudo ufw allow from VULTR_IP to any port 6379

sudo ufw reload
```

### Create MySQL User for Mercenary

```sql
CREATE USER 'scraper'@'%' IDENTIFIED BY 'ImCEO3696';
GRANT SELECT, INSERT, UPDATE ON paidfor.* TO 'scraper'@'%';
FLUSH PRIVILEGES;
```

### Set Redis Password

In Coolify Redis environment or config:
```
REDIS_PASSWORD=your-redis-password
```

---

## Step 2: Create Vultr VPS

### Specs

- **Plan**: `vc2-1c-1gb` ($6/mo) - cheapest option
- **Region**: New York (ewr) or closest to Mission Control
- **OS**: Ubuntu 22.04 LTS
- **IPv6**: Enable with /64 subnet (for rotation)

### Create via Web UI

1. Go to vultr.com → Deploy → Cloud Compute
2. Select region, plan, OS
3. Enable IPv6
4. Add startup script (see below)
5. Deploy

### Create via API

```bash
curl -X POST "https://api.vultr.com/v2/instances" \
  -H "Authorization: Bearer BPSKCNK323AWFIBBQZKR3UU7YNUGUA37YYVA" \
  -H "Content-Type: application/json" \
  -d '{
    "region": "ewr",
    "plan": "vc2-1c-1gb",
    "os_id": 387,
    "label": "mercenary-01",
    "enable_ipv6": true,
    "script_id": "YOUR_STARTUP_SCRIPT_ID"
  }'
```

---

## Step 3: Mercenary Setup Script

Save this as a Vultr Startup Script, or run manually after SSH:

```bash
#!/bin/bash
set -e

echo "=== Mercenary VPS Setup ==="

# Update system
apt-get update && apt-get upgrade -y

# Install PHP 8.3
apt-get install -y software-properties-common
add-apt-repository ppa:ondrej/php -y
apt-get update
apt-get install -y \
    php8.3-cli \
    php8.3-curl \
    php8.3-mbstring \
    php8.3-xml \
    php8.3-zip \
    php8.3-mysql \
    php8.3-redis \
    git \
    unzip

# Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# yt-dlp
curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp
chmod a+rx /usr/local/bin/yt-dlp

# ffmpeg (for thumbnail extraction if needed)
apt-get install -y ffmpeg

# Clone repo
cd /opt
git clone https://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@github.com/dashw00d/paidfor.git paidfor
cd paidfor/backend

# Install dependencies (no dev)
composer install --no-dev --optimize-autoloader --no-interaction

echo "=== Base setup complete. Now configure .env ==="
```
https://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@github.com:dashw00d/paidfor.git
---

## Step 4: Configure Mercenary .env

Create `/opt/paidfor/backend/.env`:

```env
APP_NAME="PaidFor Mercenary"
APP_ENV=production
APP_KEY=base64:iMHwtjujn13JcC5iSBXZYX+KYXB/lbvgao0yBYZmyGQ=
APP_DEBUG=false
APP_URL=http://localhost

# Connect to Mission Control MySQL
DB_CONNECTION=mysql
DB_HOST=154.53.46.109
DB_PORT=3306
DB_DATABASE=paidfor
DB_USERNAME=ryan
DB_PASSWORD=AnrMKPlAhwpeQQ7RH7ZAyOZmgwswxZ9iMoXxoXRMphnJb6Rk9Sa8ExBc4fRv448r

# Connect to Mission Control Redis
REDIS_CLIENT=predis
REDIS_HOST=154.53.46.109
REDIS_PASSWORD=idUiAFmD8xJacK4eexgaJrkDuBqOO4P1GkYPnxLNnNjcMRU91oOeAlJeIqPqeeBj
REDIS_PORT=6379

# Queue via Redis
QUEUE_CONNECTION=redis
CACHE_STORE=redis

# Identify this worker in Horizon dashboard
HORIZON_NAME=vultr-mercenary-01

# Scraper settings
SCRAPER_IPV6_ENABLED=true
SCRAPER_IPV6_PREFIX=2001:19f0:1000:eb2b
SCRAPER_QUEUE=scraper
SCRAPER_SLEEP_REQUESTS=1.5
SCRAPER_MIN_SLEEP=2
SCRAPER_MAX_SLEEP=10

# Self-destruct capability (optional)
VULTR_API_KEY=BPSKCNK323AWFIBBQZKR3UU7YNUGUA37YYVA
VULTR_INSTANCE_ID=a1840526-d146-4431-9832-dba4c0591fa0
```

**Important**: `APP_KEY` must match Mission Control exactly.

---

## Step 5: Start Horizon Worker

### Test First

```bash
cd /opt/paidfor/backend
php artisan horizon
```

You should see it connect and start processing jobs from the `scraper` queue.

### Create Systemd Service

Create `/etc/systemd/system/horizon.service`:

```ini
[Unit]
Description=PaidFor Scraper Worker
After=network.target

[Service]
User=root
WorkingDirectory=/opt/paidfor/backend
ExecStart=/usr/bin/php artisan horizon
Restart=always
RestartSec=5
StandardOutput=append:/var/log/horizon.log
StandardError=append:/var/log/horizon.log

[Install]
WantedBy=multi-user.target
```

Enable and start:

```bash
systemctl daemon-reload
systemctl enable horizon
systemctl start horizon
systemctl status horizon
```

---

## Step 6: Update Mission Control Firewall

Now that you have the Vultr IP, update Mission Control's firewall:

```bash
# On Mission Control
sudo ufw allow from VULTR_IP to any port 3306
sudo ufw allow from VULTR_IP to any port 6379
sudo ufw reload
```

---

## IPv6 Rotation Setup

If your Vultr has a /64 IPv6 subnet, you can rotate source IPs to avoid rate limits.

### Check Your IPv6 Subnet

```bash
ip -6 addr show
# Look for your /64 prefix, e.g., 2001:19f0:5:1234::/64
```

### Configure in .env

```env
SCRAPER_IPV6_ENABLED=true
SCRAPER_IPV6_PREFIX=2001:19f0:5:1234
```

The scraper will generate random IPs within this /64 for each request.

---

## Operations

### Check Status

```bash
# View Horizon status
systemctl status horizon

# View logs
tail -f /var/log/horizon.log

# Check if connected to Mission Control
cd /opt/paidfor/backend
php artisan tinker
>>> DB::connection()->getPdo()  # Should not error
>>> Redis::ping()               # Should return PONG
```

### Update Code

```bash
cd /opt/paidfor/backend
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan horizon:terminate
# Systemd will auto-restart
```

### View in Horizon Dashboard

On Mission Control, visit `/horizon` to see the mercenary worker listed under "Supervisors".

---

## Rotation: When Blocked

When YouTube blocks the mercenary IP:

### Option A: Manual Rotation

1. **Destroy old VPS** (Vultr dashboard or API)
2. **Create new VPS** with same startup script
3. **Update .env** with new instance ID
4. **Update Mission Control firewall** with new IP
5. **Start Horizon**

### Option B: Automated Script

Run this from Mission Control to rotate:

```bash
#!/bin/bash
# rotate-mercenary.sh

VULTR_API_KEY="your-api-key"
REGION="ewr"
PLAN="vc2-1c-1gb"
OS_ID="387"  # Ubuntu 22.04
STARTUP_SCRIPT_ID="your-script-id"
MISSION_CONTROL_IP="your-mc-ip"

# Get old instance ID
OLD_ID=$(cat /tmp/mercenary-id 2>/dev/null || echo "")
OLD_IP=$(cat /tmp/mercenary-ip 2>/dev/null || echo "")

# Destroy old
if [ -n "$OLD_ID" ]; then
    echo "Destroying old mercenary: $OLD_ID"
    curl -s -X DELETE "https://api.vultr.com/v2/instances/$OLD_ID" \
        -H "Authorization: Bearer $VULTR_API_KEY"

    # Remove old firewall rule
    if [ -n "$OLD_IP" ]; then
        ufw delete allow from $OLD_IP to any port 3306
        ufw delete allow from $OLD_IP to any port 6379
    fi
fi

# Create new
echo "Creating new mercenary..."
RESPONSE=$(curl -s -X POST "https://api.vultr.com/v2/instances" \
    -H "Authorization: Bearer $VULTR_API_KEY" \
    -H "Content-Type: application/json" \
    -d "{
        \"region\": \"$REGION\",
        \"plan\": \"$PLAN\",
        \"os_id\": $OS_ID,
        \"script_id\": \"$STARTUP_SCRIPT_ID\",
        \"enable_ipv6\": true,
        \"label\": \"mercenary-$(date +%s)\"
    }")

NEW_ID=$(echo $RESPONSE | jq -r '.instance.id')
echo $NEW_ID > /tmp/mercenary-id

# Wait for IP assignment
sleep 30
NEW_IP=$(curl -s "https://api.vultr.com/v2/instances/$NEW_ID" \
    -H "Authorization: Bearer $VULTR_API_KEY" | jq -r '.instance.main_ip')
echo $NEW_IP > /tmp/mercenary-ip

# Add firewall rule
ufw allow from $NEW_IP to any port 3306
ufw allow from $NEW_IP to any port 6379
ufw reload

echo "New mercenary: $NEW_ID at $NEW_IP"
echo "Wait 2-3 minutes for setup script to complete, then check Horizon dashboard."
```

---

## Troubleshooting

### Can't Connect to MySQL

```bash
# Test from mercenary
mysql -h MISSION_CONTROL_IP -u scraper -p paidfor

# If timeout: check firewall on Mission Control
# If access denied: check MySQL user/password
```

### Can't Connect to Redis

```bash
# Test from mercenary
redis-cli -h MISSION_CONTROL_IP -a your-redis-password ping

# Should return PONG
```

### Horizon Not Processing Jobs

1. Check queue name matches: `SCRAPER_QUEUE=scraper`
2. Verify Redis connection
3. Check Horizon config includes `scraper` queue
4. View logs: `tail -f /var/log/horizon.log`

### yt-dlp Errors

```bash
# Update yt-dlp
yt-dlp -U

# Test manually
yt-dlp --dump-json "https://www.youtube.com/watch?v=dQw4w9WgXcQ"
```

---

## Cost Optimization

- **$6/mo** for always-on scraper
- **$0.01/hr** if you destroy when not scraping
- Use Vultr API to spin up only when queue has jobs

## Security Notes

- Mercenary has **limited** MySQL permissions (SELECT, INSERT, UPDATE only)
- Mercenary cannot DROP tables or access other databases
- If compromised, attacker gets YouTube scraping capability, not your full database
- Redis password prevents unauthorized queue access
