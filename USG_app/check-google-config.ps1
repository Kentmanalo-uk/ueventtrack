# Google OAuth Configuration Checker
# This script helps diagnose Google Sign-In issues

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Google OAuth Configuration Checker       " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Read app.json
$appJson = Get-Content "app.json" | ConvertFrom-Json
$owner = $appJson.expo.owner
$slug = $appJson.expo.slug
$package = $appJson.expo.android.package

Write-Host "📱 App Configuration" -ForegroundColor Yellow
Write-Host "   Owner: $owner" -ForegroundColor White
Write-Host "   Slug: $slug" -ForegroundColor White
Write-Host "   Package: $package" -ForegroundColor White
Write-Host ""

# Expected redirect URI
$redirectUri = "https://auth.expo.io/@$owner/$slug"

Write-Host "🔗 Expected Redirect URI" -ForegroundColor Yellow
Write-Host "   $redirectUri" -ForegroundColor Green
Write-Host ""

# Extract Web Client ID from App.jsx
$appJsx = Get-Content "App.jsx" -Raw
$clientIdPattern = "clientId:\s*'([^']+)'"
$clientIdMatch = [regex]::Match($appJsx, $clientIdPattern)
if ($clientIdMatch.Success) {
    $clientId = $clientIdMatch.Groups[1].Value
    Write-Host "Web Client ID Found" -ForegroundColor Yellow
    Write-Host "   $clientId" -ForegroundColor Green
} else {
    Write-Host "Web Client ID not found in App.jsx" -ForegroundColor Red
    $clientId = "NOT_FOUND"
}
Write-Host ""

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Required Google Cloud Console Setup      " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "✅ Step 1: OAuth Consent Screen" -ForegroundColor Yellow
Write-Host "   Go to: https://console.cloud.google.com/apis/credentials/consent" -ForegroundColor Gray
Write-Host ""
Write-Host "   Configure:" -ForegroundColor White
Write-Host "   [ ] User Type: External" -ForegroundColor White
Write-Host "   [ ] App name: U-EventTrack" -ForegroundColor White
Write-Host "   [ ] Authorized domains: expo.dev, ueventtrack.online" -ForegroundColor White
Write-Host "   [ ] Scopes: openid, profile, email" -ForegroundColor White
Write-Host "   [ ] Publishing status: PUBLISHED (not Testing)" -ForegroundColor Green
Write-Host ""

Write-Host "✅ Step 2: Web Client ID Configuration" -ForegroundColor Yellow
Write-Host "   Go to: https://console.cloud.google.com/apis/credentials" -ForegroundColor Gray
Write-Host ""
Write-Host "   Your Web Client ID:" -ForegroundColor White
Write-Host "   $clientId" -ForegroundColor Cyan
Write-Host ""
Write-Host "   Add this Authorized Redirect URI:" -ForegroundColor White
Write-Host "   $redirectUri" -ForegroundColor Green
Write-Host ""

Write-Host "✅ Step 3: Android Client ID (for APK)" -ForegroundColor Yellow
Write-Host "   Required for production APK distribution" -ForegroundColor Gray
Write-Host ""
Write-Host "   Run: eas credentials" -ForegroundColor White
Write-Host "   Get your SHA-1 fingerprint, then:" -ForegroundColor White
Write-Host ""
Write-Host "   Create OAuth Client ID:" -ForegroundColor White
Write-Host "   [ ] Type: Android" -ForegroundColor White
Write-Host "   [ ] Package name: $package" -ForegroundColor Cyan
Write-Host "   [ ] SHA-1: (from eas credentials)" -ForegroundColor White
Write-Host ""

Write-Host "✅ Step 4: Enable Required APIs" -ForegroundColor Yellow
Write-Host "   Go to: https://console.cloud.google.com/apis/library" -ForegroundColor Gray
Write-Host ""
Write-Host "   Enable these APIs:" -ForegroundColor White
Write-Host "   [ ] People API" -ForegroundColor White
Write-Host "   [ ] Google Sign-In API" -ForegroundColor White
Write-Host ""

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Common Issues & Solutions                " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "ERROR: 'Access blocked: This app's request is invalid'" -ForegroundColor Red
Write-Host "   Fix: Complete OAuth Consent Screen setup" -ForegroundColor Yellow
Write-Host ""

Write-Host "ERROR: 'redirect_uri_mismatch'" -ForegroundColor Red
Write-Host "   Fix: Add redirect URI to Web Client ID:" -ForegroundColor Yellow
Write-Host "      $redirectUri" -ForegroundColor Green
Write-Host ""

Write-Host "ERROR: '403: access_denied'" -ForegroundColor Red
Write-Host "   Fix: PUBLISH the app (not in Testing mode)" -ForegroundColor Yellow
Write-Host "      Go to OAuth Consent Screen and click PUBLISH APP" -ForegroundColor Green
Write-Host ""

Write-Host "ERROR: 'Error 12501' (Android)" -ForegroundColor Red
Write-Host "   Fix: Create Android OAuth Client ID with correct SHA-1" -ForegroundColor Yellow
Write-Host ""

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Next Steps                               " -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "1. Open Google Cloud Console in your browser" -ForegroundColor White
Write-Host "2. Complete the 4 steps listed above" -ForegroundColor White
Write-Host "3. Wait 5 minutes for changes to propagate" -ForegroundColor White
Write-Host "4. Test Google Sign-In in your app" -ForegroundColor White
Write-Host ""

$openBrowser = Read-Host "Open Google Cloud Console now? (y/n)"
if ($openBrowser -eq "y") {
    Start-Process "https://console.cloud.google.com/apis/credentials/consent"
    Write-Host "✅ Opened OAuth Consent Screen in browser" -ForegroundColor Green
}

Write-Host ""
Write-Host "For detailed troubleshooting, see: TROUBLESHOOTING_GOOGLE_SIGNIN.md" -ForegroundColor Gray
Write-Host ""
