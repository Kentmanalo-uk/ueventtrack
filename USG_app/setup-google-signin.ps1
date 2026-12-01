# Google Sign-In Setup Script for U-EventTrack APK
# Run this script to get your SHA-1 fingerprint and build your APK

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  U-EventTrack APK - Google Sign-In Setup  " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Check if we're in the correct directory
if (!(Test-Path "app.json")) {
    Write-Host "❌ Error: app.json not found. Please run this script from the USG_app directory." -ForegroundColor Red
    exit 1
}

Write-Host "✅ Current directory: $(Get-Location)" -ForegroundColor Green
Write-Host ""

# Step 1: Get SHA-1 Fingerprint
Write-Host "📋 Step 1: Getting SHA-1 Fingerprint..." -ForegroundColor Yellow
Write-Host ""
Write-Host "Opening EAS credentials. Please follow these steps:" -ForegroundColor Cyan
Write-Host "  1. Select: Android" -ForegroundColor White
Write-Host "  2. Select: preview (or production)" -ForegroundColor White
Write-Host "  3. Select: Keystore: Manage everything needed to build" -ForegroundColor White
Write-Host "  4. Copy the SHA-1 fingerprint" -ForegroundColor White
Write-Host ""

# Launch EAS credentials
eas credentials

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Step 2: Google Cloud Console Instructions
Write-Host "📋 Step 2: Configure Google Cloud Console" -ForegroundColor Yellow
Write-Host ""
Write-Host "Now go to Google Cloud Console and:" -ForegroundColor Cyan
Write-Host "  1. Open: https://console.cloud.google.com/" -ForegroundColor White
Write-Host "  2. Go to: APIs & Services → Credentials" -ForegroundColor White
Write-Host "  3. Click: + CREATE CREDENTIALS → OAuth client ID" -ForegroundColor White
Write-Host "  4. Select: Android" -ForegroundColor White
Write-Host "  5. Enter:" -ForegroundColor White
Write-Host "     - Name: U-EventTrack Android" -ForegroundColor Gray
Write-Host "     - Package name: com.emnl2004.USG_app" -ForegroundColor Gray
Write-Host "     - SHA-1: (paste the fingerprint you copied)" -ForegroundColor Gray
Write-Host "  6. Click: CREATE" -ForegroundColor White
Write-Host ""

$continue = Read-Host "Have you completed Google Cloud Console setup? (y/n)"

if ($continue -ne "y") {
    Write-Host ""
    Write-Host "⚠️  Please complete Google Cloud Console setup before building the APK." -ForegroundColor Yellow
    Write-Host "    Then run this script again or manually run: eas build --platform android --profile preview" -ForegroundColor Yellow
    Write-Host ""
    exit 0
}

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Step 3: Build APK
Write-Host "📋 Step 3: Building APK..." -ForegroundColor Yellow
Write-Host ""
Write-Host "Starting EAS Build. This may take 10-15 minutes..." -ForegroundColor Cyan
Write-Host ""

eas build --platform android --profile preview

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "✅ Build complete!" -ForegroundColor Green
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Cyan
Write-Host "  1. Download the APK from: https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds" -ForegroundColor White
Write-Host "  2. Install on a test device" -ForegroundColor White
Write-Host "  3. Test Google Sign-In with different accounts" -ForegroundColor White
Write-Host "  4. Share APK with students" -ForegroundColor White
Write-Host ""
Write-Host "For detailed instructions, see: GOOGLE_SIGNIN_SETUP.md" -ForegroundColor Gray
Write-Host ""
