# QSD Server - Docker Deployment Guide

Complete guide for deploying QSD Server using Docker and Docker Compose.

## Overview

Docker support for QSD Server provides:
- ✅ Multi-stage optimized builds
- ✅ HTTP and WebSocket server containers
- ✅ Nginx reverse proxy support
- ✅ Health checks and automatic restarts
- ✅ Volume mounts for logs and configuration
- ✅ Production-ready deployment
- ✅ Easy scaling and orchestration

## Requirements

- Docker 20.10+
- Docker Compose 2.0+
- 1GB RAM minimum (2GB recommended)
- Linux/macOS/Windows with WSL2

## Quick Start

### 1. Clone and Configure

```bash
# Clone repository
git clone https://github.com/your-username/qsd-server.git
cd qsd-server

# Copy environment file
cp .env.docker .env

# Edit configuration
nano .env
```

### 2. Build and Start

```bash
# Build images
docker-compose build

# Start services
docker-compose up -d

# View logs
docker-compose logs -f
```

### 3. Verify Deployment

```bash
# Check running containers
docker-compose ps

# Test HTTP API
curl http://localhost:8000

# Test WebSocket (requires wscat)
npm install -g wscat
wscat -c ws://localhost:9000
```

## Docker Compose Services

### HTTP Server (qsd-http)

Runs the QSD HTTP API server.

**Configuration:**
```yaml
qsd-http:
  ports:
    - "8000:8000"
  volumes:
    - ./logs:/var/log/qsd
    - ./.env:/app/.env:ro
  command: php -S 0.0.0.0:8000 -t public public/router.php
```

**Access:** http://localhost:8000

### WebSocket Server (qsd-websocket)

Runs the QSD WebSocket server for real-time subscriptions.

**Configuration:**
```yaml
qsd-websocket:
  ports:
    - "9000:9000"
  environment:
    - QSD_WS_HOST=0.0.0.0
    - QSD_WS_PORT=9000
    - QSD_WS_WORKERS=2
  command: php bin/qsd-server-ws
```

**Access:** ws://localhost:9000

### Nginx Reverse Proxy (optional)

Optional Nginx reverse proxy for production deployments.

**Enable with profile:**
```bash
docker-compose --profile with-proxy up -d
```

**Configuration:**
- HTTP API: http://localhost:80/api
- WebSocket: ws://localhost:80/ws
- Health check: http://localhost:80/health

## Environment Variables

### Application Settings

```env
# Environment
QSD_ENV=production
QSD_DEBUG=false

# HTTP Server
QSD_HTTP_PORT=8000

# WebSocket Server
QSD_WS_HOST=0.0.0.0
QSD_WS_PORT=9000
QSD_WS_WORKERS=2
QSD_WS_MAX_CONNECTIONS=10000
```

### Nginx Settings (optional)

```env
NGINX_HTTP_PORT=80
NGINX_HTTPS_PORT=443
```

### Security Settings

```env
API_KEY=your-secret-api-key
JWT_SECRET=your-jwt-secret
CORS_ALLOWED_ORIGINS=http://localhost:3000
RATE_LIMIT_MAX_REQUESTS=100
RATE_LIMIT_WINDOW_SECONDS=60
```

## Common Operations

### Start Services

```bash
# Start all services
docker-compose up -d

# Start specific service
docker-compose up -d qsd-http

# Start with Nginx proxy
docker-compose --profile with-proxy up -d
```

### Stop Services

```bash
# Stop all services
docker-compose down

# Stop and remove volumes
docker-compose down -v
```

### View Logs

```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f qsd-http
docker-compose logs -f qsd-websocket

# Last 100 lines
docker-compose logs --tail=100
```

### Restart Services

```bash
# Restart all
docker-compose restart

# Restart specific service
docker-compose restart qsd-websocket
```

### Execute Commands

```bash
# Enter container shell
docker-compose exec qsd-http bash

# Run Composer commands
docker-compose exec qsd-http composer install

# Check PHP version
docker-compose exec qsd-http php -v

# Check Swoole extension
docker-compose exec qsd-websocket php -m | grep swoole
```

### Update Services

```bash
# Pull latest code
git pull

# Rebuild images
docker-compose build --no-cache

# Restart services
docker-compose up -d
```

## Production Deployment

### 1. Secure Configuration

```bash
# Generate strong secrets
openssl rand -hex 32  # For API_KEY
openssl rand -hex 32  # For JWT_SECRET

# Update .env with production values
QSD_ENV=production
QSD_DEBUG=false
API_KEY=<generated-key>
JWT_SECRET=<generated-secret>
```

### 2. Use Nginx Reverse Proxy

```bash
# Enable proxy with SSL
docker-compose --profile with-proxy up -d

# Configure SSL certificates (Let's Encrypt)
docker-compose exec nginx sh
apk add certbot certbot-nginx
certbot --nginx -d your-domain.com
```

### 3. Configure Firewall

```bash
# Allow only HTTP/HTTPS
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp

# Block direct access to backend ports
sudo ufw deny 8000/tcp
sudo ufw deny 9000/tcp
```

### 4. Set Resource Limits

Edit `docker-compose.yml`:

```yaml
qsd-http:
  deploy:
    resources:
      limits:
        cpus: '1.0'
        memory: 512M
      reservations:
        cpus: '0.5'
        memory: 256M
```

### 5. Enable Log Rotation

```bash
# Configure Docker logging
# Edit docker-compose.yml
logging:
  driver: "json-file"
  options:
    max-size: "10m"
    max-file: "3"
```

### 6. Health Checks

Built-in health checks monitor service status:

```bash
# Check health status
docker-compose ps

# View health check logs
docker inspect qsd-http-server | grep -A 10 Health
```

### 7. Backup Strategy

```bash
# Backup logs
tar -czf qsd-logs-$(date +%Y%m%d).tar.gz logs/

# Backup configuration
cp .env .env.backup
```

## Scaling

### Horizontal Scaling

Scale HTTP servers:

```bash
# Scale to 3 HTTP instances
docker-compose up -d --scale qsd-http=3

# Use load balancer (Nginx/HAProxy)
```

### Vertical Scaling

Adjust resource limits:

```yaml
deploy:
  resources:
    limits:
      cpus: '2.0'
      memory: 1G
```

## Troubleshooting

### Container Won't Start

```bash
# Check logs
docker-compose logs qsd-http

# Check container status
docker-compose ps

# Inspect container
docker inspect qsd-http-server
```

### Swoole Not Loaded

```bash
# Enter container
docker-compose exec qsd-websocket bash

# Check Swoole
php -m | grep swoole

# Rebuild if needed
docker-compose build --no-cache qsd-websocket
```

### Port Already in Use

```bash
# Check what's using the port
sudo lsof -i :8000
sudo lsof -i :9000

# Change port in .env
QSD_HTTP_PORT=8001
QSD_WS_PORT=9001

# Restart
docker-compose down && docker-compose up -d
```

### Permission Issues

```bash
# Fix log directory permissions
sudo chown -R $(id -u):$(id -g) logs/

# Or run with correct user
docker-compose exec --user qsd qsd-http bash
```

### Network Issues

```bash
# Inspect network
docker network inspect qsd_qsd-network

# Recreate network
docker-compose down
docker network prune
docker-compose up -d
```

## Performance Tuning

### Optimize PHP

Edit `Dockerfile` to add PHP configuration:

```dockerfile
RUN echo "memory_limit = 256M" > /usr/local/etc/php/conf.d/memory.ini && \
    echo "opcache.enable = 1" > /usr/local/etc/php/conf.d/opcache.ini
```

### Optimize Swoole

Adjust WebSocket worker count:

```env
QSD_WS_WORKERS=4  # Match CPU cores
QSD_WS_MAX_CONNECTIONS=50000
```

### Optimize Nginx

Edit [nginx.conf](docker/nginx/nginx.conf):

```nginx
worker_processes auto;
worker_connections 4096;
keepalive_timeout 65;
```

## Monitoring

### Docker Stats

```bash
# Real-time stats
docker stats

# Specific container
docker stats qsd-http-server
```

### Application Logs

```bash
# Follow all logs
docker-compose logs -f

# Application logs
tail -f logs/qsd.log

# Nginx logs
tail -f logs/nginx/access.log
```

### Health Endpoints

```bash
# HTTP health check
curl http://localhost:8000/health

# Container health
docker-compose ps
```

## Development vs Production

### Development Setup

```bash
# Use development environment
cp .env.docker .env
sed -i 's/QSD_ENV=production/QSD_ENV=development/' .env
sed -i 's/QSD_DEBUG=false/QSD_DEBUG=true/' .env

# Mount source code for live reload
docker-compose -f docker-compose.dev.yml up -d
```

### Production Setup

```bash
# Use production environment
QSD_ENV=production
QSD_DEBUG=false

# Use optimized builds
docker-compose build --no-cache

# Run with resource limits
docker-compose up -d
```

## Security Best Practices

1. **Never commit .env files**
   ```bash
   echo ".env" >> .gitignore
   ```

2. **Use secrets management**
   - Docker secrets (Swarm)
   - Kubernetes secrets
   - HashiCorp Vault

3. **Regular updates**
   ```bash
   docker-compose pull
   docker-compose build --no-cache
   docker-compose up -d
   ```

4. **Scan for vulnerabilities**
   ```bash
   docker scan qsd-server
   ```

5. **Run as non-root user**
   - Already configured in Dockerfile
   - User: `qsd`

## Migration from Development

1. Export data (if applicable)
2. Update `.env` with production values
3. Build production images
4. Start services with `docker-compose up -d`
5. Verify deployment
6. Configure monitoring and backups

## CI/CD Integration

### GitHub Actions

```yaml
name: Deploy
on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Build and push
        run: |
          docker-compose build
          docker-compose push
      - name: Deploy
        run: |
          ssh user@server 'cd /app && docker-compose pull && docker-compose up -d'
```

### GitLab CI

```yaml
deploy:
  stage: deploy
  script:
    - docker-compose build
    - docker-compose up -d
  only:
    - main
```

## See Also

- [Server Architecture](README.md)
- [WebSocket Support](WEBSOCKET.md)
- [Middleware Pipeline](MIDDLEWARE.md)
- [Performance Tuning](PERFORMANCE.md)

## Support

- GitHub Issues: https://github.com/your-username/qsd-server/issues
- Documentation: https://qsd-docs.example.com
- Community: https://discord.gg/qsd
