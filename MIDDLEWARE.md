# QSD Server Middleware

Middleware pipeline for request/response processing.

## Architecture

```
Request → Middleware Pipeline → Handler → Response
           ↓
        1. Logging
        2. CORS
        3. Rate Limiting
        4. Authentication
```

## Available Middlewares

### 1. LoggingMiddleware
Logs all requests and responses.

```php
use QSD\Server\Middleware\LoggingMiddleware;

$middleware = new LoggingMiddleware(
    logFile: '/var/log/qsd-server.log',
    logHeaders: false
);
```

**Features:**
- Request/response logging
- Execution time tracking
- Optional header logging
- Async-safe file writing

### 2. CorsMiddleware
Handles CORS (Cross-Origin Resource Sharing).

```php
use QSD\Server\Middleware\CorsMiddleware;

$middleware = new CorsMiddleware(
    allowOrigin: '*',
    allowMethods: 'GET, POST, PUT, DELETE, OPTIONS',
    allowHeaders: 'Content-Type, Authorization',
    maxAge: 86400
);
```

**Features:**
- Automatic OPTIONS handling
- Configurable origins
- Preflight request support

### 3. RateLimitMiddleware
Rate limiting per IP address.

```php
use QSD\Server\Middleware\RateLimitMiddleware;

$middleware = new RateLimitMiddleware(
    maxRequests: 100,        // Max requests
    windowSeconds: 60,       // Time window
    blockDurationSeconds: 300 // Block duration
);
```

**Features:**
- IP-based rate limiting
- Automatic blocking
- Rate limit headers (X-RateLimit-*)
- Configurable thresholds

### 4. AuthMiddleware
Token-based authentication.

```php
use QSD\Server\Middleware\AuthMiddleware;

$middleware = new AuthMiddleware(
    apiKey: 'your-secret-key',
    required: false
);
```

**Features:**
- Bearer token support
- API key validation
- Optional authentication
- 401 responses for unauthorized requests

## Usage

### Basic Setup

```php
use QSD\Server\Middleware\MiddlewarePipeline;
use QSD\Server\Middleware\{CorsMiddleware, LoggingMiddleware, RateLimitMiddleware};

// Create pipeline
$pipeline = new MiddlewarePipeline();

// Add middlewares (order matters!)
$pipeline->add(new LoggingMiddleware());
$pipeline->add(new CorsMiddleware());
$pipeline->add(new RateLimitMiddleware());

// Process request
$response = $pipeline->process($request, function($req) use ($handler) {
    return $handler->handle($req);
});
```

### Custom Middleware

Create your own middleware by implementing `MiddlewareInterface`:

```php
use QSD\Server\Middleware\MiddlewareInterface;
use QSD\Server\Server\{Request, Response};

class CustomMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): ?Response
    {
        // Before request
        // ... do something ...
        
        // Process request
        $response = $next($request);
        
        // After request
        // ... modify response ...
        
        return $response;
    }
}
```

### Configuration

Edit `public/router.php` to configure middlewares:

```php
$pipeline = new MiddlewarePipeline();

// Logging (always first)
$pipeline->add(new LoggingMiddleware(
    logFile: __DIR__ . '/../logs/requests.log'
));

// CORS
$pipeline->add(new CorsMiddleware(
    allowOrigin: 'https://example.com'
));

// Rate limiting
$pipeline->add(new RateLimitMiddleware(
    maxRequests: 1000,
    windowSeconds: 60
));

// Authentication (optional)
if (getenv('QSD_REQUIRE_AUTH') === 'true') {
    $pipeline->add(new AuthMiddleware(
        apiKey: getenv('QSD_API_KEY'),
        required: true
    ));
}
```

## Testing

Test middleware with curl:

```bash
# Normal request
curl -X POST http://localhost:8080/qsd \
  -H "Content-Type: application/json" \
  -d '{"query":"get User {id:1,fields:[id,name]}"}'

# With authentication
curl -X POST http://localhost:8080/qsd \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer your-token" \
  -d '{"query":"list User {fields:[id]}"}'

# Rate limit test (send 101 requests rapidly)
for i in {1..101}; do
  curl -s -X POST http://localhost:8080/qsd \
    -H "Content-Type: application/json" \
    -d '{"query":"list User {fields:[id]}"}' \
    | jq '.error'
done
```

## Performance Impact

| Middleware | Overhead | Notes |
|------------|----------|-------|
| Logging | ~0.1ms | File I/O |
| CORS | ~0.01ms | Header manipulation |
| Rate Limiting | ~0.05ms | Memory-based |
| Auth | ~0.02ms | Token validation |

**Total:** ~0.2ms average overhead

## Production Recommendations

1. **Enable logging** for debugging
2. **Configure CORS** for specific origins
3. **Set rate limits** based on expected traffic
4. **Enable authentication** for sensitive endpoints
5. **Monitor logs** for suspicious activity

## See Also

- [Server Architecture](README.md#architecture)
- [Configuration](README.md#configuration)
- [Performance Tuning](PERFORMANCE.md)
