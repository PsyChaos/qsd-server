#!/bin/bash
set -e

# QSD Server Docker Entrypoint Script

# Color output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check PHP version
log_info "Checking PHP version..."
PHP_VERSION=$(php -r "echo PHP_VERSION;")
log_info "PHP version: $PHP_VERSION"

# Check Swoole extension (for WebSocket)
if php -m | grep -q swoole; then
    log_info "Swoole extension is loaded"
    SWOOLE_VERSION=$(php -r "echo phpversion('swoole');")
    log_info "Swoole version: $SWOOLE_VERSION"
else
    log_warn "Swoole extension not found - WebSocket server will not work"
fi

# Check if .env file exists
if [ ! -f ".env" ]; then
    log_warn ".env file not found, using default configuration"
fi

# Create log directory if it doesn't exist
if [ ! -d "/var/log/qsd" ]; then
    log_info "Creating log directory..."
    mkdir -p /var/log/qsd
fi

# Display environment
log_info "Environment: ${QSD_ENV:-production}"
log_info "Debug mode: ${QSD_DEBUG:-false}"

# Run composer install if vendor directory is missing
if [ ! -d "vendor" ]; then
    log_info "Installing composer dependencies..."
    composer install --no-dev --optimize-autoloader
fi

# Execute the main command
log_info "Starting QSD Server..."
log_info "Command: $@"

exec "$@"
