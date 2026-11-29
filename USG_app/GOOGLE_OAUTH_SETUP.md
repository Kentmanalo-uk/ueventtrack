# Google OAuth Setup Guide for UEvent Mobile App

## Current Error: "400. That's an error. The server cannot process the request because it is malformed."

This error occurs because the redirect URI doesn't match what's configured in Google Cloud Console.

## Step 1: Find Your Redirect URI

1. Open your Expo app and check the console logs
2. Look for: `Google OAuth Redirect URI: com.emnl2004.USG_app:///`
3. Copy this exact URI

## Step 2: Configure OAuth Client in Google Cloud Console

### For Android Client:

1. Go to: https://console.cloud.google.com/apis/credentials?project=uevent-512603
2. Find the Android OAuth client with ID: `1030695005918-mmtgvscrvaa61tvihoblntclt2tu5aud`
3. If it doesn't exist, click **"+ CREATE CREDENTIALS"** > **"OAuth client ID"**
4. Select **"Android"**
5. Fill in:
   - **Name**: UEvent Android App
   - **Package name**: `com.emnl2004.USG_app`
   - **SHA-1 certificate fingerprint**: `58:E8:52:FF:7C:9A:84:3F:08:3E:1D:97:1C:23:91:5C:6B:5D:7F:91`
6. Click **"CREATE"**
7. Copy the Client ID

### For Web Client (iOS/Expo Go):

1. In the same credentials page, click **"+ CREATE CREDENTIALS"** > **"OAuth client ID"**
2. Select **"Web application"**
3. Fill in:
   - **Name**: UEvent Mobile Web
   - **Authorized redirect URIs**: 
     - `com.emnl2004.USG_app:///`
     - `https://auth.expo.io/@emnl1215s-team/uevent`
4. Click **"CREATE"**
5. Copy the Client ID

## Step 3: Update App.jsx

Update lines 648-649 in `USG_app/App.jsx` with your actual Client IDs:

```javascript
clientId: 'YOUR_WEB_CLIENT_ID.apps.googleusercontent.com', // Web Client ID
androidClientId: 'YOUR_ANDROID_CLIENT_ID.apps.googleusercontent.com', // Android Client ID
```

## Step 4: Configure OAuth Consent Screen

1. Go to: https://console.cloud.google.com/apis/credentials/consent?project=uevent-512603
2. Add your test email addresses under **"Test users"**
3. Make sure these scopes are included:
   - `openid`
   - `profile`
   - `email`

## Step 5: Wait and Test

1. Wait 5-10 minutes for changes to propagate
2. Close and restart your Expo app
3. Try Google Sign-In again

## Troubleshooting

### If you still get Error 400:

1. Check the console log for the actual redirect URI being used
2. Make sure it EXACTLY matches what's in Google Cloud Console
3. The redirect URI format should be: `com.emnl2004.USG_app:///`

### If you get "Access blocked" or "invalid_client":

1. The Client IDs in App.jsx don't match what's in Google Cloud Console
2. Double-check you copied the correct Client IDs
3. Make sure you're in the correct Google Cloud project (uevent-512603)

### Alternative: Use Expo Auth Proxy

If direct redirect doesn't work, switch back to Expo proxy:

```javascript
const redirectUri = AuthSession.makeRedirectUri({
  useProxy: true, // Use Expo's auth proxy
});
```

And add this redirect URI to your Web OAuth client:
- `https://auth.expo.io/@emnl1215s-team/uevent`

## Current Configuration

- **Package Name**: `com.emnl2004.USG_app`
- **Bundle ID**: `com.emnl2004.USG_app`
- **Expo Owner**: `emnl1215s-team`
- **Expo Slug**: `uevent`
- **SHA-1**: `58:E8:52:FF:7C:9A:84:3F:08:3E:1D:97:1C:23:91:5C:6B:5D:7F:91`
