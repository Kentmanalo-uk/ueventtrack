# Google OAuth Error Fix

## Error: "Access blocked: Authorization Error - Error 400: invalid_request"

This error occurs because the OAuth client configuration is incomplete.

## Root Cause
Google OAuth requires the redirect URI to be explicitly whitelisted in both the Web and Android OAuth clients.

## Solution Steps

### Step 1: Add Redirect URI to Android OAuth Client

1. Go to https://console.cloud.google.com/apis/credentials
2. Find your **Android OAuth client**: `1030695005918-mmtgvscrvaa61tvihoblntclt2tu5aud`
3. Click **Edit** (pencil icon)
4. This is an Android client, so it doesn't have "Authorized redirect URIs"
5. Verify these settings:
   - **Package name**: `com.emnl2004.USG_app`
   - **SHA-1 certificate fingerprint**: `58:E8:52:FF:7C:9A:84:3F:08:3E:1D:97:1C:23:91:5C:6B:5D:7F:91`

### Step 2: Add Redirect URI to Web OAuth Client

1. Find your **Web OAuth client**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
2. Click **Edit**
3. Under **"Authorized redirect URIs"**, add these URIs:
   ```
   https://auth.expo.io/@emnl1215s-team/uevent
   http://localhost:8081
   exp://localhost:8081
   ```
4. Click **Save**

### Step 3: Add OAuth Consent Screen Information

1. Go to **OAuth consent screen** in Google Console
2. Make sure these are configured:
   - App name
   - User support email
   - Developer contact information
3. Under **Scopes**, add:
   - `openid`
   - `profile`
   - `email`
4. Under **Test users**, add your Google account email
5. Click **Save and Continue**

### Step 4: Wait and Test

1. Wait **5-10 minutes** for Google's changes to propagate
2. Close and restart the mobile app completely
3. Try Google Sign-In again

## Alternative: Use Expo Dev Client

If Expo Go continues to have issues, create a development build:

```bash
# Install expo dev client
npm install expo-dev-client

# Create development build
npx expo run:android
# or
eas build --profile development --platform android
```

## Verification

After completing the steps, your OAuth clients should have:

**Android Client** (`1030695005918-mmtgvscrvaa61tvihoblntclt2tu5aud`):
- Application type: Android
- Package name: com.emnl2004.USG_app
- SHA-1: 58:E8:52:FF:7C:9A:84:3F:08:3E:1D:97:1C:23:91:5C:6B:5D:7F:91

**Web Client** (`1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`):
- Application type: Web application
- Authorized redirect URIs:
  - https://auth.expo.io/@emnl1215s-team/uevent
  - http://localhost:3000 (for frontend)
  - Any other URIs you need

**OAuth Consent Screen**:
- Publishing status: Testing (can add test users)
- Scopes: openid, profile, email
- Test users: Your email added

## Debug Tips

If still not working, check:

1. **Clear Google account cache on device**:
   - Settings → Apps → Google → Storage → Clear Cache

2. **Try different Google account**:
   - Use an account that's listed as a test user

3. **Check error details**:
   - Click "error details" link in the error message
   - Share the specific error code

4. **Verify redirect URI format**:
   - Must use https:// (not http://)
   - Must match exactly (no trailing slash unless you added one)
   - Case-sensitive

## Common Issues

### "redirect_uri_mismatch"
- The redirect URI isn't added to authorized URIs
- Check both Web and Android clients

### "access_denied"
- App is not verified by Google
- Add your account as a test user in OAuth consent screen

### "invalid_client"
- Wrong client ID
- Client ID doesn't match the platform (using iOS ID on Android)

### "unauthorized_client"
- Client not authorized for this grant type
- Scopes not properly configured

## Current Configuration

**App Details**:
- Expo owner: emnl1215s-team
- Expo slug: uevent
- Package: com.emnl2004.USG_app
- Scheme: com.emnl2004.USG_app

**Expected Redirect URI**:
```
https://auth.expo.io/@emnl1215s-team/uevent
```

**OAuth Clients**:
- Web: 1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95
- Android: 1030695005918-mmtgvscrvaa61tvihoblntclt2tu5aud
