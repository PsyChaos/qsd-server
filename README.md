# QSD Server

High-performance HTTP server for QSD (Query Simple Definition).

## Features

- 🚀 **High Performance**: Swoole-based async/event-driven architecture
- 🔄 **Zero Downtime**: Hot reload workers without stopping the server
- 🛡️ **Production Ready**: Process management, error handling, graceful shutdown
- 🔌 **Flexible**: Automatic fallback to PHP built-in server for development
- 📦 **Self-contained**: No external services required (uses in-memory storage)

## Requirements

- PHP 8.2+
- Swoole extension (optional, for production)

## Installation

```bash
# Clone or create project
cd qsd-server

# Install dependencies
composer install

# Configure environment
cp .env.example .env
```

## Usage

### Start Server

```bash
# With default settings (localhost:8000)
./bin/qsd-server start

# With custom host/port
./bin/qsd-server start --host=0.0.0.0 --port=9000
```

### Stop Server (Swoole only)

```bash
./bin/qsd-server stop
```

### Reload Server (Swoole only)

```bash
./bin/qsd-server reload
```

### Check Status

```bash
./bin/qsd-server status
```

## Testing

Send a POST request to `/qsd` with a QSD query:

```bash
curl -X POST http://localhost:8000/qsd \
  -H "Content-Type: application/json" \
  -d '{"query": "get User { id: 1, fields: [id, name, email] }"}'
```

Example queries:

```qsd
# Get single user
get User { id: 1, fields: [id, name, email, role] }

# List all users
list User { fields: [id, name, email] }

# List with filter
list User { where: { role: "admin" }, fields: [id, name, role] }

# Custom action - ban user
call User.ban { id: 2, args: { reason: "Spam" } }

# Custom action - promote user
call User.promote { id: 3, args: { role: "moderator" } }
```

## Architecture

```
qsd-server/
├── bin/
│   └── qsd-server          # CLI entry point
├── src/
│   ├── Server/
│   │   ├── ServerInterface.php
│   │   ├── SwooleServer.php
│   │   ├── PhpBuiltinServer.php
│   │   ├── ServerFactory.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── RequestHandler.php
│   │   └── MemoryDataFetcher.php
│   └── Config/
│       └── Config.php
└── resources/
    └── UserResource.php    # Example resource
```

## Configuration

Edit `.env` file:

```env
QSD_HOST=0.0.0.0
QSD_PORT=8000
QSD_WORKERS=4
```

## Production Deployment

1. **Install Swoole**:
```bash
pecl install swoole
```

2. **Enable Swoole in php.ini**:
```ini
extension=swoole.so
```

3. **Run as daemon** (add to composer.json):
```json
{
  "scripts": {
    "serve": "php bin/qsd-server start"
  }
}
```

4. **Process manager** (systemd, supervisor, etc.):
```ini
[program:qsd-server]
command=/usr/bin/php /path/to/qsd-server/bin/qsd-server start
autostart=true
autorestart=true
```

## License

MIT
