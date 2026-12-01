# Build U-EventTrack APK
# This script handles the symlink issue on Windows

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Building U-EventTrack APK               " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Check if we're in the correct directory
if (!(Test-Path "app.json")) {
    Write-Host "❌ Error: app.json not found. Please run this script from the USG_app directory." -ForegroundColor Red
    exit 1
}

# Check if backend symlink exists in parent directory
$symlinkPath = "..\backend\public\storage"
$symlinkExists = $false

if (Test-Path $symlinkPath) {
    # Check if it's a symlink
    $item = Get-Item $symlinkPath -Force
    if ($item.Attributes -band [System.IO.FileAttributes]::ReparsePoint) {
        $symlinkExists = $true
        Write-Host "⚠️  Found symlink in backend directory: $symlinkPath" -ForegroundColor Yellow
        Write-Host "    This needs to be temporarily removed for EAS Build to work on Windows" -ForegroundColor Yellow
        Write-Host ""
        
        $remove = Read-Host "Remove symlink temporarily and restore after build? (y/n)"
        
        if ($remove -eq "y") {
            Write-Host "🗑️  Removing symlink..." -ForegroundColor Yellow
            Remove-Item $symlinkPath -Force
            Write-Host "✅ Symlink removed" -ForegroundColor Green
            Write-Host ""
        } else {
            Write-Host "❌ Build cancelled. Please manually remove the symlink before building." -ForegroundColor Red
            Write-Host "   Command: Remove-Item '..\backend\public\storage' -Force" -ForegroundColor Gray
            exit 1
        }
    }
}

# Start EAS Build
Write-Host "🚀 Starting EAS Build..." -ForegroundColor Cyan
Write-Host ""

eas build --platform android --profile preview

$buildSuccess = $LASTEXITCODE -eq 0

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan

# Restore symlink if it was removed
if ($symlinkExists) {
    Write-Host ""
    Write-Host "🔄 Restoring backend symlink..." -ForegroundColor Yellow
    
    # Navigate to backend directory
    Push-Location "..\backend"
    
    # Recreate symlink using Laravel command
    php artisan storage:link
    
    Pop-Location
    
    Write-Host "✅ Symlink restored" -ForegroundColor Green
}

Write-Host ""

if ($buildSuccess) {
    Write-Host "✅ Build completed successfully!" -ForegroundColor Green
    Write-Host ""
    Write-Host "Next steps:" -ForegroundColor Cyan
    Write-Host "  1. Download APK from: https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds" -ForegroundColor White
    Write-Host "  2. Test on a device" -ForegroundColor White
    Write-Host "  3. Share with students" -ForegroundColor White
} else {
    Write-Host "❌ Build failed. Check the error messages above." -ForegroundColor Red
}

Write-Host ""
