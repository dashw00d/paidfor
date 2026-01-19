# Shill Detector

A monorepo application for tracking brand sponsorships across YouTube creators, built with Laravel (backend) and Astro (frontend).

## Project Structure

```
/home/ryan/sites/shill-detector/
├── backend/                 # Laravel (The Data Factory)
│   ├── app/
│   │   ├── Data/            # spatie/laravel-data (Type Definitions)
│   │   ├── Jobs/            # Queue Workers (CSV Import)
│   │   └── Models/          # Eloquent Models (Brand, Sponsorship)
│   ├── database/
│   │   └── migrations/      # Schema for SponsorBlock data
│   ├── routes/
│   │   └── api.php          # The JSON endpoints for Astro
│   └── config/
│       └── typescript-transformer.php  # Config for generating TS types
│
├── frontend/                # Astro (The Venue Builder)
│   ├── public/              # Static assets
│   ├── src/
│   │   ├── components/      # React Interactive Charts
│   │   ├── pages/
│   │   │   └── brands/
│   │   │       └── [slug].astro  # The Dynamic Route
│   │   └── types/
│   │       └── generated.d.ts    # Auto-generated from Laravel
│   └── astro.config.mjs
│
├── .gitignore
└── README.md
```

## Getting Started

### Prerequisites

- PHP 8.3+
- Composer
- Node.js 20+
- npm

### Backend Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The API will be available at `http://127.0.0.1:8000`.

### Frontend Setup

```bash
cd frontend
npm install
npm run dev
```

The development server will be available at `http://localhost:4321`.

## Type Bridge

The backend uses `spatie/laravel-data` and `spatie/laravel-typescript-transformer` to automatically generate TypeScript types for the frontend.

### Generating Types

From the backend directory:

```bash
php artisan typescript:transform
```

This generates `frontend/src/types/generated.d.ts` containing TypeScript interfaces that match your Laravel Data classes.

### Example Data Class

```php
// backend/app/Data/BrandData.php
#[TypeScript]
class BrandData extends Data
{
    public function __construct(
        public string $name,
        public string $slug,
        public int $shill_score,
        public int $total_sponsorships,
        public array $monthly_history,
    ) {}
}
```

## API Endpoints

- `GET /api/brands` - List all brands
- `GET /api/brands/{slug}` - Get a specific brand

## Building for Production

### Backend

Configure your production environment variables and run:

```bash
php artisan config:cache
php artisan route:cache
```

### Frontend

Build static files:

```bash
cd frontend
npm run build
```

The built files will be in `frontend/dist/` ready to deploy to any static hosting.

## Architecture Benefits

- **Isolation**: If the CSV import crashes (backend), your frontend stays online because it's just static HTML
- **Type Safety**: You can't break the frontend by changing a column name without `generated.d.ts` warning you immediately
- **Performance**: Astro generates static HTML at build time, served from CDN
