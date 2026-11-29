# Fix Mobile Google Sign-In - Redirect URI Error

## Error: "Error 400: invalid_request"
**Redirect URI:** `com.emnl2004.USG_app://redirect`

## Cause
The redirect URI is not authorized in Google Cloud Console.

## Solution

### Option 1: Add Redirect URI to Web Client (Quick Fix)

1. **Go to:** https://console.cloud.google.com/apis/credentials

2. **Click on your Web OAuth client:**
   - Client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`

3. **Under "Authorized redirect URIs", click "+ ADD URI"**

4. **Add this EXACT URI:**
   ```
   com.emnl2004.USG_app://redirect
   ```

5. **Click SAVE**

6. **Wait 5 minutes** for changes to propagate

7. **Try again on mobile**

### Option 2: Create Separate Android Client (Recommended)

For production, you should create a dedicated Android OAuth client:

#### Step 1: Get SHA-1 Fingerprint

**For Expo Development:**
The SHA-1 for Expo Go is managed by Expo. You need to:

1. Build with EAS:
   ```bash
   cd USG_app
   eas build:configure
   eas credentials
   ```

2. Or use this debug SHA-1 (for testing only):
   ```
   58:E8:52:FF:7C:9A:84:3F:08:3E:1D:97:1C:23:91:5C:6B:5D:7F:91
   ```

#### Step 2: Create Android OAuth Client

1. **Go to:** https://console.cloud.google.com/apis/credentials

2. **Click:** "+ CREATE CREDENTIALS" → "OAuth client ID"

3. **Application type:** Android

4. **Name:** U-EventTrack Android

5. **Package name:**
   ```
   com.emnl2004.USG_app
   ```

6. **SHA-1 certificate fingerprint:**
   - Paste the SHA-1 from above
   - For Expo Go, leave it blank or use Expo's SHA-1

7. **Click CREATE**

8. **Copy the new Client ID** (if different)

9. **Update USG_app/App.jsx** if Client ID changed

#### Step 3: Test

1. Close and reopen the app
2. Click "Sign up with Google"
3. Should work now!

## Quick Check

### Your Current Setup:
- **Package name:** `com.emnl2004.USG_app`
- **Redirect URI:** `com.emnl2004.USG_app://redirect`
- **Client ID:** `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`

### What Google Console Should Have:

**Web OAuth Client:**
```
Authorized JavaScript origins:
- http://localhost:3000
- http://localhost:5173
- https://ueventtrack.online
- https://auth.expo.io

Authorized redirect URIs:
- http://localhost:3000
- http://localhost:5173
- https://ueventtrack.online
- https://auth.expo.io
- com.emnl2004.USG_app://redirect  ← ADD THIS
```

## Testing Steps

After adding the redirect URI:

1. **Wait 5 minutes**
2. **Close the app completely** (swipe away from recent apps)
3. **Reopen the app**
4. **Click "Sign up with Google"**
5. **Should work!** ✅

## Troubleshooting

### Still getting "invalid_request"?
- Double-check the URI is **exactly**: `com.emnl2004.USG_app://redirect`
- No spaces, no typos
- Wait the full 5 minutes
- Clear app cache

### "redirect_uri_mismatch"?
- The URI in Google Console doesn't match exactly
- Check for extra spaces or slashes

### "unauthorized_client"?
- Create an Android OAuth client
- Add the package name and SHA-1

## For Production

When publishing to Play Store:

1. **Get the production SHA-1:**
   ```bash
   keytool -list -v -keystore your-release-key.keystore -alias your-key-alias
   ```

2. **Add to Android OAuth client:**
   - Go to your Android client
   - Click "Add fingerprint"
   - Paste production SHA-1
   - Save

3. **Keep the redirect URI:**
   ```
   com.emnl2004.USG_app://redirect
   ```

## Expected Result

After fix:
✅ Google sign-in popup opens
✅ User can select account
✅ Redirects back to app
✅ User is logged in as **Student**
✅ Sees student dashboard

## Need Help?

If still not working:
1. Share screenshot of Google Console OAuth client settings
2. Check if you're using Expo Go or standalone build
3. Verify app.json has correct package name

---

**TL;DR:** Add `com.emnl2004.USG_app://redirect` to your Google OAuth client's authorized redirect URIs, wait 5 minutes, try again.
