# QSD WebSocket Support

Real-time subscriptions and push notifications for QSD Server.

## Overview

WebSocket support enables real-time data subscriptions, allowing clients to receive automatic updates when data changes without repeatedly polling the server.

## Features

- ✅ Real-time query subscriptions
- ✅ Configurable polling intervals
- ✅ Multiple subscriptions per client
- ✅ Automatic reconnection support
- ✅ Efficient subscription management
- ✅ Swoole-based (high performance)

## Requirements

- PHP 8.2+
- Swoole extension

## Installation

```bash
# Install Swoole
sudo pecl install swoole
echo "extension=swoole.so" | sudo tee -a /etc/php/8.2/cli/php.ini

# Verify installation
php -m | grep swoole
```

## Starting the WebSocket Server

```bash
# Default (0.0.0.0:9000)
./bin/qsd-server-ws

# Custom host/port
./bin/qsd-server-ws localhost 9000
```

## Message Protocol

All messages are JSON with the following structure:

```json
{
  "type": "subscribe|unsubscribe|query|data|error|ping|pong",
  "id": "unique-message-id",
  "payload": { }
}
```

### Message Types

#### 1. Subscribe

Subscribe to a query for real-time updates.

**Client → Server:**
```json
{
  "type": "subscribe",
  "id": "msg_123",
  "payload": {
    "query": "list User { fields: [id, name, email] }",
    "interval": 2000
  }
}
```

**Server → Client (Response):**
```json
{
  "type": "subscribed",
  "id": "msg_123",
  "payload": {
    "subscriptionId": "sub_xyz789",
    "query": "list User { fields: [id, name, email] }",
    "interval": 2000
  }
}
```

#### 2. Data Updates

Server sends data updates at the specified interval.

**Server → Client:**
```json
{
  "type": "data",
  "payload": {
    "data": {
      "User": [
        {"id": 1, "name": "Alice", "email": "alice@example.com"},
        {"id": 2, "name": "Bob", "email": "bob@example.com"}
      ]
    },
    "subscriptionId": "sub_xyz789",
    "timestamp": 1701234567
  }
}
```

#### 3. Unsubscribe

Cancel a subscription.

**Client → Server:**
```json
{
  "type": "unsubscribe",
  "payload": {
    "subscriptionId": "sub_xyz789"
  }
}
```

#### 4. One-time Query

Execute a query once without subscribing.

**Client → Server:**
```json
{
  "type": "query",
  "id": "msg_456",
  "payload": {
    "query": "get User { id: 1, fields: [id, name] }"
  }
}
```

**Server → Client:**
```json
{
  "type": "data",
  "id": "msg_456",
  "payload": {
    "User": {"id": 1, "name": "Alice"}
  }
}
```

#### 5. Error

Error responses.

**Server → Client:**
```json
{
  "type": "error",
  "id": "msg_123",
  "payload": {
    "message": "Invalid query syntax"
  }
}
```

#### 6. Ping/Pong

Heartbeat for connection monitoring.

**Client → Server:**
```json
{
  "type": "ping"
}
```

**Server → Client:**
```json
{
  "type": "pong"
}
```

## JavaScript Client Example

```javascript
// Connect to WebSocket server
const ws = new WebSocket('ws://localhost:9000');

ws.onopen = () => {
  console.log('Connected');
  
  // Subscribe to a query
  ws.send(JSON.stringify({
    type: 'subscribe',
    id: 'sub1',
    payload: {
      query: 'list User { fields: [id, name, email] }',
      interval: 2000  // Update every 2 seconds
    }
  }));
};

ws.onmessage = (event) => {
  const message = JSON.parse(event.data);
  
  switch (message.type) {
    case 'subscribed':
      console.log('Subscribed:', message.payload.subscriptionId);
      break;
    
    case 'data':
      console.log('Data update:', message.payload.data);
      break;
    
    case 'error':
      console.error('Error:', message.payload.message);
      break;
  }
};

// Unsubscribe later
function unsubscribe(subscriptionId) {
  ws.send(JSON.stringify({
    type: 'unsubscribe',
    payload: { subscriptionId }
  }));
}
```

## HTML Test Client

Open in browser: `http://localhost:8000/websocket-client.html`

The test client provides:
- Connection management
- Query testing
- Subscription management
- Real-time message viewing

## Use Cases

### 1. Real-time Dashboard

```javascript
// Subscribe to user stats
ws.send(JSON.stringify({
  type: 'subscribe',
  payload: {
    query: 'aggregate User { function: "count" }',
    interval: 5000  // Update every 5 seconds
  }
}));
```

### 2. Live Data Feed

```javascript
// Subscribe to recent posts
ws.send(JSON.stringify({
  type: 'subscribe',
  payload: {
    query: 'list Post { limit: 10, sort: ["-created_at"], fields: [id, title, created_at] }',
    interval: 1000  // Update every second
  }
}));
```

### 3. Monitoring Specific Record

```javascript
// Monitor a specific user
ws.send(JSON.stringify({
  type: 'subscribe',
  payload: {
    query: 'get User { id: 123, fields: [id, name, status, last_seen] }',
    interval: 3000
  }
}));
```

## Performance

- **Connections:** 10,000+ concurrent connections (Swoole)
- **Subscriptions:** Unlimited per client
- **Overhead:** ~0.5ms per subscription check
- **Memory:** ~1KB per active subscription

## Architecture

```
Client (Browser/App)
    ↓
WebSocket Connection
    ↓
SwooleWebSocketServer
    ↓
SubscriptionManager → Subscriptions
    ↓
QueryExecutor → QSD Core
    ↓
DataFetcher → Data Source
```

## Configuration

Edit `.env`:

```env
# WebSocket settings
QSD_WS_HOST=0.0.0.0
QSD_WS_PORT=9000
QSD_WS_WORKERS=2
QSD_WS_MAX_CONNECTIONS=10000
```

## Production Deployment

1. **Run as daemon:**
```bash
nohup ./bin/qsd-server-ws > /var/log/qsd-ws.log 2>&1 &
```

2. **Use supervisor:**
```ini
[program:qsd-websocket]
command=/usr/bin/php /path/to/qsd-server/bin/qsd-server-ws
autostart=true
autorestart=true
user=www-data
stdout_logfile=/var/log/qsd-ws.log
```

3. **Nginx reverse proxy:**
```nginx
location /ws {
    proxy_pass http://127.0.0.1:9000;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
}
```

## Troubleshooting

### Swoole not installed

```bash
sudo pecl install swoole
echo "extension=swoole.so" | sudo tee -a /etc/php/8.2/cli/php.ini
```

### Connection refused

- Check if server is running: `ps aux | grep qsd-server-ws`
- Check port: `lsof -i :9000`
- Check firewall: `sudo ufw allow 9000`

### High CPU usage

- Reduce subscription intervals
- Limit subscriptions per client
- Increase worker count

## See Also

- [Server Architecture](README.md)
- [Middleware](MIDDLEWARE.md)
- [Performance Tuning](PERFORMANCE.md)
