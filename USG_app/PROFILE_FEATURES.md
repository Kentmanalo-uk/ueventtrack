# Profile Management Features

## Overview
Added comprehensive profile management features to the mobile app Settings tab.

## Features Implemented

### 1. ✅ Edit Profile Information
- **Location**: Settings Tab → Profile Section → "Edit Profile" button
- **Backend**: `PUT /api/student-profile`
- **Fields**:
  - Name (editable)
  - Email (editable with validation)
- **Features**:
  - Form validation
  - Success/error messages
  - Auto-refresh dashboard after update

### 2. ✅ Change Password
- **Location**: Settings Tab → Profile Section → "Change Password" button
- **Backend**: `PUT /api/student-password`
- **Fields**:
  - Current password (required)
  - New password (min 6 characters)
  - Confirm new password (must match)
- **Features**:
  - Password strength validation
  - Confirmation matching
  - Secure input fields
  - Success/error feedback

### 3. ✅ Upload Profile Picture
- **Location**: Settings Tab → Profile Section → "Change Photo" button
- **Backend**: `POST /api/student-profile-image`
- **Options**:
  - Take photo with camera
  - Choose from photo library
- **Features**:
  - Image cropping (1:1 aspect ratio)
  - Quality optimization (0.8)
  - Permission handling
  - Upload progress indicator
  - Displays current profile picture or initials placeholder

## Backend Endpoints

### Update Profile
```
PUT /api/student-profile
Authorization: Bearer {token}

Request Body:
{
  "name": "Student Name",
  "email": "student@example.com"
}

Response:
{
  "message": "Profile updated successfully.",
  "user": { ... }
}
```

### Change Password
```
PUT /api/student-password
Authorization: Bearer {token}

Request Body:
{
  "current_password": "old_password",
  "password": "new_password",
  "password_confirmation": "new_password"
}

Response:
{
  "message": "Password changed successfully."
}
```

### Upload Profile Image
```
POST /api/student-profile-image
Authorization: Bearer {token}
Content-Type: multipart/form-data

Request Body:
{
  "profile_image": (file)
}

Response:
{
  "message": "Profile image updated.",
  "profile_image": "profile-images/xyz.jpg"
}
```

## UI Components

### Profile Picture Display
- Circular profile picture (100x100)
- Shows uploaded image from backend
- Falls back to initials placeholder (green background)
- Border highlight (green, 3px)

### Action Buttons
- **Edit Profile**: Opens modal with name/email form
- **Change Password**: Opens modal with password fields
- **Change Photo**: Opens image picker modal

### Modals
1. **Edit Profile Modal**
   - Name input field
   - Email input field
   - Cancel/Save buttons
   - Loading state during submission

2. **Change Password Modal**
   - Current password field
   - New password field
   - Confirm password field
   - Cancel/Change Password buttons
   - Validation messages

3. **Upload Photo Modal**
   - Take Photo option (camera icon)
   - Choose from Library option (gallery icon)
   - Cancel button
   - Upload progress indicator

## Permissions Required
- Camera permission (for taking photos)
- Media library permission (for choosing from gallery)

## Testing Steps

### 1. Test Edit Profile
1. Open mobile app and login
2. Navigate to Settings tab
3. Tap "Edit Profile" button
4. Update name and/or email
5. Tap "Save Changes"
6. ✅ Should show success message
7. ✅ Profile should refresh with new data

### 2. Test Change Password
1. Navigate to Settings tab
2. Tap "Change Password" button
3. Enter current password
4. Enter new password (min 6 chars)
5. Confirm new password
6. Tap "Change Password"
7. ✅ Should show success message
8. ✅ Can login with new password

### 3. Test Upload Profile Picture
1. Navigate to Settings tab
2. Tap "Change Photo" button
3. Option A - Take Photo:
   - Grant camera permission
   - Take a photo
   - Crop if needed
   - ✅ Should upload and display
4. Option B - Choose from Library:
   - Grant media library permission
   - Select a photo
   - Crop if needed
   - ✅ Should upload and display

## Validation Rules

### Profile Update
- Name: Required, max 255 characters
- Email: Required, valid email format, unique in database

### Password Change
- Current password: Required, must match existing
- New password: Required, min 6 characters
- Password confirmation: Required, must match new password

### Profile Image
- File type: jpg, jpeg, png, webp
- Max size: 2MB (2048KB)
- Aspect ratio: 1:1 (square, enforced by cropper)

## Error Handling
- Network errors: "Network error. Please try again."
- Validation errors: Specific field errors from backend
- Permission denied: "Permission to access [camera/photos] is required!"
- Image too large: Backend returns max size error
- Password mismatch: "New passwords do not match."
- Password too short: "Password must be at least 6 characters."

## File Structure
```
USG_app/
├── App.jsx                     # Main app with SettingsTab component
├── styles.js                   # Added profile & modal styles
└── package.json               # Added expo-image-picker dependency
```

## Dependencies Added
- `expo-image-picker`: ~58.0.17

## Next Steps to Complete Setup

1. **Install dependencies**:
   ```bash
   cd USG_app
   npm install
   ```

2. **Start the app**:
   ```bash
   npm start
   # or
   ./start-app.bat
   ```

3. **Test on Android device**:
   - Scan QR code with Expo Go app
   - Login with student account
   - Navigate to Settings tab
   - Test all three features

4. **Verify backend is running**:
   ```bash
   cd backend
   php artisan serve
   ```

## Known Issues & Notes
- Profile image stored in `storage/app/public/profile-images/`
- Requires `php artisan storage:link` to be run on backend
- Image URL format: `{API_BASE_URL}/storage/{profile_image}`
- Student record fields (course, year_level, student_id) are read-only
- Only name and email are editable from mobile app
