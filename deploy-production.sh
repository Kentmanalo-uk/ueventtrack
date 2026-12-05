#!/bin/bash
# Production Deployment Script for UEventTrack
# Usage: ./deploy-production.sh

set -e  # Exit on error

echo "=================================="
echo "🚀 UEventTrack Production Deploy"
echo "=================================="
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration - EDIT THESE
PROJECT_DIR="/var/www/ueventtrack"
PHP_VERSION="8.2"
WEB_SERVER="nginx"  # or "apache2"

echo -e "${YELLOW}📂 Project Directory: ${PROJECT_DIR}${NC}"
echo ""

# Navigate to project
cd "$PROJECT_DIR" || exit 1

# Step 1: Git Pull
echo -e "${GREEN}Step 1/8:${NC} Pulling latest code..."
git pull origin main
echo "✅ Code updated"
echo ""

# Step 2: Backend Dependencies
echo -e "${GREEN}Step 2/8:${NC} Installing backend dependencies..."
cd backend
composer install --no-dev --optimize-autoloader --no-interaction
echo "✅ Composer dependencies installed"
echo ""

# Step 3: Run Migrations
echo -e "${GREEN}Step 3/8:${NC} Running database migrations..."
php artisan migrate --force
echo "✅ Migrations complete"
echo ""

# Step 4: Clear Caches
echo -e "${GREEN}Step 4/8:${NC} Clearing caches..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear
echo "✅ Caches cleared"
echo ""

# Step 5: Rebuild Caches
echo -e "${GREEN}Step 5/8:${NC} Rebuilding optimized caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo "✅ Caches rebuilt"
echo ""

# Step 6: Sync Fines - CRITICAL!
echo -e "${GREEN}Step 6/8:${NC} Syncing fines for late attendances..."
php artisan fines:sync-late
echo "✅ Fines synced"
echo ""

# Step 7: Set Permissions
echo -e "${GREEN}Step 7/8:${NC} Setting permissions..."
chmod -R 775 storage bootstrap/cache
if [ -d "/var/www/ueventtrack/backend" ]; then
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || {
        echo -e "${YELLOW}⚠️  Could not change ownership (might need sudo)${NC}"
    }
fi
echo "✅ Permissions set"
echo ""

# Step 8: Restart Services
echo -e "${GREEN}Step 8/8:${NC} Restarting services..."
if command -v systemctl &> /dev/null; then
    sudo systemctl restart "php${PHP_VERSION}-fpm" 2>/dev/null || {
        echo -e "${YELLOW}⚠️  Could not restart PHP-FPM (might need sudo)${NC}"
    }
    sudo systemctl restart "$WEB_SERVER" 2>/dev/null || {
        echo -e "${YELLOW}⚠️  Could not restart $WEB_SERVER (might need sudo)${NC}"
    }
    echo "✅ Services restarted"
else
    echo -e "${YELLOW}⚠️  systemctl not available, please restart services manually${NC}"
fi
echo ""

# Verification
echo "=================================="
echo -e "${GREEN}✅ DEPLOYMENT COMPLETE!${NC}"
echo "=================================="
echo ""
echo "🔍 Running diagnostics..."
php artisan fines:diagnose
echo ""
echo "=================================="
echo -e "${GREEN}📊 DEPLOYMENT SUMMARY${NC}"
echo "=================================="
echo "✅ Code deployed from main branch"
echo "✅ Dependencies installed"
echo "✅ Database migrations run"
echo "✅ Caches cleared and rebuilt"
echo "✅ Fines synced"
echo "✅ Services restarted"
echo ""
echo "🌐 Test your deployment:"
echo "   https://ueventtrack.online/fines"
echo ""
echo -e "${YELLOW}💡 TIP: If fines don't show, check:${NC}"
echo "   1. Browser console (F12)"
echo "   2. Laravel logs: tail -f storage/logs/laravel.log"
echo "   3. Run: php artisan fines:diagnose"
echo ""
