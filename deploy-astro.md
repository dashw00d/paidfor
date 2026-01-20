# Astro Frontend Deployment (Coolify)

Deploy the Astro frontend to Coolify alongside the Laravel backend.

## Prerequisites

- Coolify running on your VPS
- Backend API already deployed at `api.yourdomain.com`
- Domain pointed to your server

---

## Step 1: Create Application in Coolify

1. **Projects** → Select your project
2. **New Resource** → **Application**
3. Connect same GitHub repo as backend
4. **Build Pack**: Nixpacks
5. **Base Directory**: `frontend`
6. **Port**: `4321`

---

## Step 2: Environment Variables

Set in Coolify **Environment Variables**:

```env
PUBLIC_API_URL=https://api.yourdomain.com/api
```

Add any other public environment variables your frontend needs:

```env
PUBLIC_SITE_NAME="Your Site Name"
PUBLIC_ANALYTICS_ID=UA-XXXXX
```

**Note**: Only `PUBLIC_*` variables are available in client-side code.

---

## Step 3: Build Configuration

Coolify with Nixpacks should auto-detect Astro. If you need to customize, create `frontend/nixpacks.toml`:

```toml
[phases.setup]
nixPkgs = ["nodejs_20"]

[phases.install]
cmds = ["npm ci"]

[phases.build]
cmds = ["npm run build"]

[start]
cmd = "npm run preview -- --host 0.0.0.0 --port 4321"
```

### Alternative: Static Export

If your Astro site is fully static, you can export and serve with nginx:

1. In `astro.config.mjs`:
   ```js
   export default defineConfig({
     output: 'static',
     // ...
   });
   ```

2. Build produces `dist/` folder
3. Serve with nginx or Coolify's static site option

---

## Step 4: Domain & SSL

1. **Application** → **Settings** → **Domains**
2. Add your domain (e.g., `yourdomain.com` and `www.yourdomain.com`)
3. Enable **Auto-generate SSL**

### DNS

```
A    @      YOUR_SERVER_IP
A    www    YOUR_SERVER_IP
```

---

## Step 5: CORS Configuration

Ensure your Laravel backend allows requests from the frontend domain.

In Laravel `config/cors.php` or via middleware:

```php
'allowed_origins' => [
    'https://yourdomain.com',
    'https://www.yourdomain.com',
],
```

Or in `.env`:
```env
CORS_ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com
```

---

## Troubleshooting

### API Calls Failing

1. Check `PUBLIC_API_URL` is correct and includes `/api`
2. Verify backend CORS allows frontend origin
3. Check browser console for CORS errors
4. Ensure backend is running and accessible

### Build Fails

```bash
# Common issues:
# - Missing dependencies: check package.json
# - Node version: ensure nixpacks uses Node 20+
# - TypeScript errors: run `npm run build` locally first
```

### 404 on Page Refresh

For SSR or hybrid Astro apps, ensure your server handles all routes:

In `astro.config.mjs`:
```js
export default defineConfig({
  output: 'server',  // or 'hybrid'
  adapter: node({ mode: 'standalone' }),
});
```

### Environment Variables Not Working

- Only `PUBLIC_*` variables are available client-side
- Rebuild after changing env vars
- Check Astro docs for runtime vs build-time variables

---

## Deployment Workflow

### Automatic

Push to `main` branch → Coolify auto-deploys both frontend and backend.

### Manual

1. In Coolify: **Application** → **Deployments** → **Deploy**

---

## Performance Tips

### Enable Caching

For static assets, Coolify/nginx can add cache headers. Or in your Astro config:

```js
// astro.config.mjs
export default defineConfig({
  vite: {
    build: {
      assetsInlineLimit: 0,
    },
  },
});
```

### CDN (Optional)

Put Cloudflare or similar in front:
1. Point DNS to Cloudflare
2. Cloudflare proxies to your server
3. Enable caching for static assets

---

## Health Check

Configure in Coolify:
- **Path**: `/` (or a dedicated health endpoint)
- **Interval**: 30 seconds
- **Timeout**: 5 seconds

---

## Multiple Environments

### Staging

Create a separate Coolify application with:
```env
PUBLIC_API_URL=https://staging-api.yourdomain.com/api
```

Domain: `staging.yourdomain.com`

### Preview Deployments

Enable Coolify's preview deployments for PRs if desired.
