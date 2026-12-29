# Configuration

## Environment Variables

Fluxor uses a `.env` file for configuration. Copy `.env.example` to `.env`:

```bash
cp .env.example .env
```

### Available Options

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_NAME` | Application name | "Fluxor App" |
| `APP_ENV` | Environment (development/production/testing) | development |
| `APP_DEBUG` | Debug mode | true |
| `APP_PORT` | Development server port | 8000 |
| `APP_URL` | Public URL, used for generated links | from the request |
| `TRUSTED_PROXIES` | Reverse proxies whose `X-Forwarded-*` headers are used | - |
| `APP_TIMEZONE` | Timezone | UTC |
| `APP_KEY` | Application key (auto-generated) | - |
| `DISABLE_FLUXOR_CACHE` | Disable the route cache (always off in development) | - |

Variables set in the server environment take precedence over these files. Files are read in this order, each overriding the previous one: `.env`, `.env.local`, `.env.{APP_ENV}`.

Numeric values are cast only when nothing is lost: `8000` becomes an integer, while `007` and `1.50` stay strings. Inline comments are not supported.

## Route Cache

Fluxor compiles routes to a persistent file-based cache for faster boot times. The cache is stored in `storage/cache/`.

To clear the route cache manually:

```bash
composer clear-router-cache
```

The cache is not used when `APP_ENV=development`, so new routes work immediately. In other environments, clear it on each deploy, or disable it:

```env
DISABLE_FLUXOR_CACHE=true
```

## Application Configuration

You can also configure paths programmatically:

```php
$app = new Fluxor\Core\App();
$app->setConfig([
    'router_path' => __DIR__ . '/custom/router',
    'views_path' => __DIR__ . '/resources/views',
    'storage_path' => __DIR__ . '/storage',
]);
```

## Config Locking

Protect critical configuration keys from modification:

```php
$app = new Fluxor\Core\App();

// Lock specific keys
$app->lockConfig('router_path', 'views_path');

// Lock all configuration
$app->lockConfig();

// Check if a key is locked
if ($app->isConfigLocked('router_path')) {
    // Cannot modify
}
```

## CORS Configuration

Configure CORS globally or per route:

### Global CORS

```php
$app = new Fluxor\Core\App();
$app->cors()
    ->allowOrigin('https://myfrontend.com')
    ->allowCredentials(true)
    ->enable();
$app->run();
```

### Per-route CORS

```php
// app/router/api/users.php
use Fluxor\Core\Routing\Flow;
use Fluxor\Core\Http\Response;

Flow::cors([
    'allowed_origins' => ['https://admin.example.com'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
    'allowed_headers' => ['Content-Type', 'Authorization'],
    'max_age' => 3600
]);

Flow::GET()->do(fn($req) => Response::json(['users' => []]));
```

## Auto-detection

Fluxor automatically detects:

- **Base Path**: Root directory of your application
- **Base URL**: Current URL (protocol, host, subdirectory)

In production, set `APP_URL`. The detected URL uses the `Host` header, which the client controls, so links in emails could point elsewhere.

## Behind a Reverse Proxy

```env
APP_URL=https://app.example.com
TRUSTED_PROXIES=127.0.0.1,10.0.0.0/8
```

`getClientIp()` and `isSecure()` then use `X-Forwarded-For` and `X-Forwarded-Proto` from those proxies. Use `*` only when clients cannot reach PHP directly, since the headers can be forged.