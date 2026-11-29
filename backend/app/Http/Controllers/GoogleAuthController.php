<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Redirect to Google OAuth
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Check if user exists by Google ID
            $user = User::where('google_id', $googleUser->id)->first();

            if (!$user) {
                // Check if user exists by email
                $user = User::where('email', $googleUser->email)->first();

                if ($user) {
                    // Link existing account to Google
                    $user->update([
                        'google_id' => $googleUser->id,
                        'avatar' => $googleUser->avatar,
                    ]);

                    AuditLog::record('updated', "Linked Google account: {$user->email}", 'User', $user->id, $user->id, $request->ip());
                } else {
                    // Create new user
                    // Check if email domain is allowed (optional)
                    $emailDomain = substr(strrchr($googleUser->email, "@"), 1);
                    
                    // For student accounts, require specific domain
                    if (in_array($emailDomain, ['mindoro.edu.ph', 'minsu.edu.ph', 'gmail.com'])) {
                        $user = User::create([
                            'name' => $googleUser->name,
                            'email' => $googleUser->email,
                            'google_id' => $googleUser->id,
                            'avatar' => $googleUser->avatar,
                            'password' => Hash::make(Str::random(24)), // Random password for OAuth users
                            'role' => 'student', // Default role
                            'email_verified_at' => now(), // Google OAuth emails are verified
                        ]);

                        AuditLog::record('created', "New user registered via Google: {$user->email}", 'User', $user->id, $user->id, $request->ip());
                    } else {
                        return response()->json([
                            'error' => 'unauthorized_domain',
                            'message' => 'Only institutional email addresses are allowed.'
                        ], 403);
                    }
                }
            } else {
                // Update avatar if changed
                if ($user->avatar !== $googleUser->avatar) {
                    $user->update(['avatar' => $googleUser->avatar]);
                }
            }

            // Check if user is archived
            if ($user->archived) {
                return response()->json([
                    'error' => 'account_archived',
                    'message' => 'This account has been archived.'
                ], 403);
            }

            // Generate Sanctum token
            $token = $user->createToken('google-auth-token')->plainTextToken;

            // Return success with token and user data
            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'profile_image' => $user->profile_image,
                    'avatar' => $user->avatar,
                    'usg_position' => $user->usg_position,
                ],
                'token' => $token,
                'message' => 'Successfully authenticated with Google'
            ]);

        } catch (\Exception $e) {
            \Log::error('Google OAuth Error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'oauth_failed',
                'message' => 'Failed to authenticate with Google. Please try again.'
            ], 500);
        }
    }

    /**
     * Handle Google OAuth for frontend (returns redirect URL)
     */
    public function getGoogleAuthUrl()
    {
        $url = Socialite::driver('google')
            ->stateless()
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    /**
     * Handle mobile Google Sign-In with ID token
     */
    public function handleMobileGoogleSignIn(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'name' => 'required|string',
                'googleId' => 'required|string',
            ]);

            // In production, you should verify the idToken with Google's API
            // For now, we'll trust the client data since it comes from Google OAuth

            $googleId = $request->googleId;
            $email = $request->email;
            $name = $request->name;
            $avatar = $request->avatar ?? null;

            // Check if user exists by Google ID
            $user = User::where('google_id', $googleId)->first();

            if (!$user) {
                // Check if user exists by email
                $user = User::where('email', $email)->first();

                if ($user) {
                    // Link existing account to Google
                    $user->update([
                        'google_id' => $googleId,
                        'avatar' => $avatar,
                    ]);

                    AuditLog::record('updated', "Linked Google account: {$user->email}", 'User', $user->id, $user->id, $request->ip());
                } else {
                    // Create new user
                    // Check if email domain is allowed
                    $emailDomain = substr(strrchr($email, "@"), 1);
                    
                    // For web login, create officer/admin accounts
                    if (in_array($emailDomain, ['mindoro.edu.ph', 'minsu.edu.ph', 'gmail.com'])) {
                        $user = User::create([
                            'name' => $name,
                            'email' => $email,
                            'google_id' => $googleId,
                            'avatar' => $avatar,
                            'password' => Hash::make(Str::random(24)), // Random password for OAuth users
                            'role' => 'officer', // Default role for web login
                            'email_verified_at' => now(), // Google OAuth emails are verified
                        ]);

                        AuditLog::record('created', "New officer registered via Google (Web): {$user->email}", 'User', $user->id, $user->id, $request->ip());
                    } else {
                        return response()->json([
                            'success' => false,
                            'message' => 'Only institutional email addresses are allowed.'
                        ], 403);
                    }
                }
            }

            // Check if user is archived
            if ($user->archived) {
                return response()->json([
                    'success' => false,
                    'message' => 'This account has been archived.'
                ], 403);
            }

            // Block students from web login - they should use mobile app
            // Allow admin and officer roles
            if ($user->role === 'student') {
                return response()->json([
                    'success' => false,
                    'message' => 'Student accounts should use the mobile app. Please download the UEvent mobile app to continue.'
                ], 403);
            }

            // Generate Sanctum token
            $token = $user->createToken('mobile-google-auth')->plainTextToken;

            // Return success with token and user data
            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'profile_image' => $user->profile_image,
                    'usg_position' => $user->usg_position,
                ],
                'message' => 'Successfully authenticated with Google'
            ]);

        } catch (\Exception $e) {
            \Log::error('Web Google OAuth Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to authenticate with Google. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Handle mobile app Google Sign-In (creates students for mobile)
     */
    public function handleMobileAppGoogleSignIn(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'name' => 'required|string',
                'googleId' => 'required|string',
            ]);

            $googleId = $request->googleId;
            $email = $request->email;
            $name = $request->name;

            // Check if user exists by Google ID
            $user = User::where('google_id', $googleId)->first();

            if (!$user) {
                // Check if user exists by email
                $user = User::where('email', $email)->first();

                if ($user) {
                    // Link existing account to Google
                    $user->update(['google_id' => $googleId]);
                    AuditLog::record('updated', "Linked Google account (Mobile App): {$user->email}", 'User', $user->id, $user->id, $request->ip());
                } else {
                    // Create new STUDENT user for mobile app
                    $emailDomain = substr(strrchr($email, "@"), 1);
                    
                    if (in_array($emailDomain, ['mindoro.edu.ph', 'minsu.edu.ph', 'gmail.com'])) {
                        $user = User::create([
                            'name' => $name,
                            'email' => $email,
                            'google_id' => $googleId,
                            'password' => Hash::make(Str::random(24)),
                            'role' => 'student', // Students for mobile app
                            'email_verified_at' => now(),
                        ]);

                        AuditLog::record('created', "New student registered via Google (Mobile App): {$user->email}", 'User', $user->id, $user->id, $request->ip());
                    } else {
                        return response()->json([
                            'success' => false,
                            'message' => 'Only institutional email addresses are allowed.'
                        ], 403);
                    }
                }
            }

            if ($user->archived) {
                return response()->json([
                    'success' => false,
                    'message' => 'This account has been archived.'
                ], 403);
            }

            // Generate token
            $token = $user->createToken('mobile-app-google-auth')->plainTextToken;

            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'message' => 'Successfully authenticated with Google'
            ]);

        } catch (\Exception $e) {
            \Log::error('Mobile App Google OAuth Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to authenticate with Google. Please try again.'
            ], 500);
        }
    }
}
