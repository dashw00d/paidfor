# Deployment Documentation

This project uses a "Mission Control + Mercenary" architecture:

- **Mission Control**: Main VPS with Coolify - hosts the app, database, Redis
- **Mercenary**: Disposable Vultr VPS for scraping - burns when blocked

## Deployment Guides

| Guide | Description |
|-------|-------------|
| [deploy-backend.md](./deploy-backend.md) | Laravel API on Coolify (nginx, PHP-FPM, Filament) |
| [deploy-astro.md](./deploy-astro.md) | Astro frontend on Coolify |
| [deploy-vultr.md](./deploy-vultr.md) | Disposable scraper VPS setup |

## Architecture

```
┌─────────────────────────────────────┐          ┌─────────────────────────────────┐
│  MISSION CONTROL (Coolify)          │          │  MERCENARY (Vultr $6/mo)        │
│                                     │          │                                 │
│  ┌─────────┐  ┌─────────────────┐   │          │  ┌───────────────────────────┐  │
│  │  Astro  │  │ Laravel+Filament│   │          │  │  Horizon Worker Only      │  │
│  │Frontend │  │ API + Horizon   │   │          │  │  - yt-dlp scraper         │  │
│  └─────────┘  └─────────────────┘   │          │  │  - IPv6 rotation          │  │
│                                     │          │  └───────────────────────────┘  │
│  ┌─────────────────────────────────┐│          │              │                  │
│  │  MySQL ◀────────────────────────┼┼──────────┼──────────────┘                  │
│  │  Redis ◀────────────────────────┼┼──────────┼──────────────                   │
│  └─────────────────────────────────┘│          │                                 │
└─────────────────────────────────────┘          └─────────────────────────────────┘
```

## Quick Reference

### Domain Setup
- `yourdomain.com` → Astro frontend (port 4321)
- `api.yourdomain.com` → Laravel backend (port 80)

### Key Fixes (Lessons Learned)

1. **Livewire 404**: Add `location ^~ /livewire` block in nginx.conf
2. **403 after login**: Add `trustProxies(at: '*')` in bootstrap/app.php
3. **SQLite migration**: `php artisan db:migrate-sqlite --fresh`

### Data Flow

1. User triggers scrape in Filament → Job pushed to Redis
2. Mercenary polls Redis → Pulls job
3. Mercenary scrapes YouTube with yt-dlp
4. Mercenary writes results to MySQL on Mission Control
5. If blocked → Destroy mercenary → Spin up new one (60 seconds)
