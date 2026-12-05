#!/bin/bash
# Quick check script to diagnose fines issue in production
# Usage: ./check-production-fines.sh

echo "=================================="
echo "🔍 Production Fines Diagnostic"
echo "=================================="
echo ""

# Configuration
PROJECT_DIR="/var/www/ueventtrack"

# Navigate to project
cd "$PROJECT_DIR/backend" || {
    echo "❌ Error: Could not find project at $PROJECT_DIR"
    exit 1
}

echo "📊 DATABASE CHECKS"
echo "===================="

# Check total fines
echo -n "Total Fines: "
php artisan tinker --execute="echo App\\Models\\Fine::count();" 2>/dev/null

# Check late fines
echo -n "Late Fines: "
php artisan tinker --execute="echo App\\Models\\Fine::where('violation_type', 'late')->count();" 2>/dev/null

# Check unpaid fines
echo -n "Unpaid Fines: "
php artisan tinker --execute="echo App\\Models\\Fine::where('payment_status', 'unpaid')->count();" 2>/dev/null

# Check late attendances
echo -n "Late Attendances: "
php artisan tinker --execute="echo App\\Models\\Attendance::where('status', 'late')->count();" 2>/dev/null

echo ""
echo "📋 FILES & COMMANDS"
echo "===================="

# Check if new commands exist
if [ -f "app/Console/Commands/DiagnoseFines.php" ]; then
    echo "✅ DiagnoseFines command exists"
else
    echo "❌ DiagnoseFines command NOT FOUND"
fi

if [ -f "app/Console/Commands/SyncLateFines.php" ]; then
    echo "✅ SyncLateFines command exists"
else
    echo "❌ SyncLateFines command NOT FOUND"
fi

echo ""
echo "🔄 GIT STATUS"
echo "===================="
cd "$PROJECT_DIR"
echo "Current branch: $(git branch --show-current)"
echo "Latest commit: $(git log -1 --oneline)"
echo "Status: $(git status -s | wc -l) uncommitted changes"

echo ""
echo "⚙️  ARTISAN COMMANDS"
echo "===================="
cd backend
echo "Available fines commands:"
php artisan list | grep "fines:" || echo "No fines commands found!"

echo ""
echo "🌐 WEB SERVER"
echo "===================="
if systemctl is-active --quiet nginx; then
    echo "✅ Nginx is running"
elif systemctl is-active --quiet apache2; then
    echo "✅ Apache is running"
else
    echo "⚠️  Web server status unknown"
fi

if systemctl is-active --quiet php8.2-fpm; then
    echo "✅ PHP-FPM is running"
else
    echo "⚠️  PHP-FPM status unknown"
fi

echo ""
echo "=================================="
echo "🎯 RECOMMENDED ACTIONS"
echo "=================================="

# Count late attendances vs fines
LATE_ATTENDANCES=$(php artisan tinker --execute="echo App\\Models\\Attendance::where('status', 'late')->count();" 2>/dev/null)
LATE_FINES=$(php artisan tinker --execute="echo App\\Models\\Fine::where('violation_type', 'late')->count();" 2>/dev/null)

if [ "$LATE_ATTENDANCES" -gt "$LATE_FINES" ]; then
    echo "⚠️  Found $LATE_ATTENDANCES late attendances but only $LATE_FINES fines"
    echo "   RUN: php artisan fines:sync-late"
elif [ "$LATE_FINES" -eq 0 ]; then
    echo "⚠️  No fines found in database"
    echo "   Either no late attendances exist, or fines need to be generated"
    echo "   RUN: php artisan fines:sync-late"
else
    echo "✅ Fines match late attendances ($LATE_FINES fines)"
    echo "   If frontend still doesn't show data:"
    echo "   1. Clear backend cache: php artisan optimize:clear"
    echo "   2. Clear browser cache (Ctrl+Shift+Delete)"
    echo "   3. Check browser console (F12) for errors"
fi

echo ""
echo "=================================="
echo "💡 QUICK FIX COMMANDS"
echo "=================================="
echo "cd $PROJECT_DIR/backend"
echo "php artisan fines:sync-late"
echo "php artisan optimize:clear"
echo "sudo systemctl restart php8.2-fpm nginx"
echo ""
