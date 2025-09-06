<?php

namespace App\Http\Controllers;

use App\Models\UserPhoto;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Helper: Normalize interests
     * Accepts string, JSON string, or array. Returns array.
     */
    private function normalizeInterests($interests)
    {
        if (empty($interests)) {
            return [];
        }

        if (is_array($interests)) {
            return $interests;
        }

        if (is_string($interests)) {
            $decoded = json_decode($interests, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            // fallback to comma-separated string
            return array_map('trim', explode(',', $interests));
        }

        return [];
    }

    // Complete or update user profile
    public function createProfile(Request $request)
    {
        $request->validate([
            'fullname' => 'required|string|max:255',
            'age' => 'required|integer|min:18|max:100',
            'gender' => 'required|in:male,female',
            'purpose' => 'nullable|string|max:255',
            'job' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
            'about' => 'nullable|string',
            'interests' => 'nullable|array',
        ]);

        $user = Auth::user();

        $user->fullname = $request->fullname;
        $user->age = $request->age;
        $user->gender = $request->gender;
        $user->purpose = $request->purpose;
        $user->job = $request->job;
        $user->education = $request->education;
        $user->about = $request->about;
        $user->interests = $request->interests ? json_encode($request->interests) : null;

        if ($request->profile_base64) {
            $imageData = $request->profile_base64;
            $image = base64_decode($imageData);
            $fileName = 'profile_' . time() . '.jpg';
            $filePath = storage_path('app/public/profiles/' . $fileName);
            if (!file_exists(dirname($filePath))) mkdir(dirname($filePath), 0755, true);
            file_put_contents($filePath, $image);
            $user->profile = asset('storage/profiles/' . $fileName);
        }

        $user->profile_complete = true;
        $user->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Profile created successfully.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'email' => $user->email,
                'age' => $user->age,
                'gender' => $user->gender,
                'purpose' => $user->purpose,
                'job' => $user->job,
                'education' => $user->education,
                'about' => $user->about,
                'interests' => $this->normalizeInterests($user->interests),
                'profile_complete' => $user->profile_complete,
                'is_verified' => $user->is_verified,
                'profile' => $user->profile,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ]
        ]);
    }

    public function uploadProfilePhoto(Request $request)
    {
        $request->validate([
            'profile' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $user = $request->user();
        if ($request->hasFile('profile')) {
            $file = $request->file('profile');
            if ($user->profile) Storage::disk('public')->delete($user->profile);
            $path = $file->store('profiles', 'public');
            $user->profile = $path;
            $user->save();
            return response()->json([
                'error' => false,
                'message' => 'Profile photo uploaded successfully',
                'profile_url' => asset("storage/$path")
            ]);
        }

        return response()->json([
            'error' => true,
            'message' => 'No profile photo uploaded'
        ], 400);
    }

    public function showProfile(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['error' => 'Unauthorized'], 401);

        $interests = $this->normalizeInterests($user->interests);
        $matchesCount = $user->matches()->count();
        $photos = $user->photos()->get()->map(fn($photo) => ['id' => $photo->id, 'url' => asset('storage/' . $photo->photo_path)]);

        return response()->json([
            'error' => false,
            'message' => 'Profile fetched successfully',
            'user' => [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'email' => $user->email,
                'age' => $user->age,
                'gender' => $user->gender,
                'purpose' => $user->purpose,
                'interests' => $interests,
                'about' => $user->about,
                'job' => $user->job,
                'education' => $user->education,
                'profile' => $user->profile ? asset('storage/' . $user->profile) : null,
                'is_verified' => $user->is_verified,
                'matches_count' => $matchesCount,
                'photos' => $photos
            ]
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['error' => true, 'message' => 'Unauthorized'], 401);

        $request->validate([
            'fullname' => 'sometimes|required|string|max:255',
            'age' => 'sometimes|required|numeric|min:18',
            'gender' => 'nullable|in:male,female',
            'purpose' => 'nullable|string|max:255',
            'interests' => 'nullable|array',
            'about' => 'nullable|string|max:1000',
            'job' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
            'profile_photo_base64' => 'nullable|string'
        ]);

        try {
            $updateData = $request->only([
                'fullname', 'age', 'gender', 'purpose', 'job', 'education', 'about', 'interests'
            ]);

            if (!empty($request->profile_photo_base64)) {
                $decoded = base64_decode($request->profile_photo_base64);
                if ($decoded !== false) {
                    $profilePhotoName = 'profile_' . Str::random(10) . '.jpg';
                    Storage::disk('public')->put('profile_photos/' . $profilePhotoName, $decoded);
                    $updateData['profile'] = $profilePhotoName;
                }
            }

            $user->update($updateData);
            $interests = $this->normalizeInterests($user->interests);
            $photos = $user->photos()->get()->map(fn($photo) => ['id' => $photo->id, 'url' => asset('storage/' . $photo->photo_path)]);

            return response()->json([
                'error' => false,
                'message' => 'Profile updated successfully',
                'user' => [
                    'id' => $user->id,
                    'fullname' => $user->fullname,
                    'username' => $user->username,
                    'age' => $user->age,
                    'gender' => $user->gender,
                    'purpose' => $user->purpose,
                    'about' => $user->about,
                    'job' => $user->job,
                    'education' => $user->education,
                    'profile' => $user->profile ? asset('storage/' . $user->profile) : null,
                    'interests' => $interests,
                    'photos' => $photos
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'Internal server error',
                'debug' => $e->getMessage()
            ], 500);
        }
    }

//     public function otherUsers(Request $request)
// {
//     $currentUser = Auth::user();
//     $users = User::where('id', '!=', $currentUser->id)
//                  ->where('is_verified', true)
//                  ->get();

//         $response = $users->map(function($user) {
//         $interests = $this->normalizeInterests($user->interests);

//         // Profile picture URL
//         $profileUrl = $user->profile ? asset('storage/' . $user->profile) : null;

//         // Other uploaded photos
//         $photos = $user->photos()->get()->map(fn($photo) => [
//             'id' => $photo->id,
//             'url' => asset('storage/' . $photo->photo_path)
//         ]);

//         return [
//             'id' => $user->id,
//             'fullname' => $user->fullname,
//             'username' => $user->username,
//             'age' => $user->age,
//             'gender' => $user->gender,
//             'purpose' => $user->purpose,
//             'interests' => $interests,
//             'about' => $user->about ?? '',
//             'profile' => $profileUrl,    // Profile picture at top
//             'photos' => $photos,         // Other uploads at bottom
//             'is_verified' => $user->is_verified
//         ];
//     });

//     return response()->json($response);
// }

    public function otherUsers(Request $request)
    {
        $currentUser = Auth::user();
        $currentUserGender = strtolower($currentUser->gender);

        if ($currentUserGender === 'male') {
            $targetGender = 'female';
        } elseif ($currentUserGender === 'female') {
            $targetGender = 'male';
        } else {
            // if gender is unknown, just return empty
            return response()->json([]);
        }

        // Fetch all other users except the logged-in user
        $users = User::where('id', '!=', $currentUser->id)
                 ->whereRaw('Lower(gender) = ? ', $targetGender)
                 ->where('is_verified', true)
                 ->get();

        $response = $users->map(function($user) {
        $interests = $this->normalizeInterests($user->interests);

            $photos = $user->photos()->get()->map(function(UserPhoto $photo){
                return asset('storage/' . $photo->photo_path);
            });

            return [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'age' => $user->age,
                'gender' => $user->gender,
                'purpose' => $user->purpose,
                'interests' => $interests ?? [],
                'about' => $user->about ?? '',
                'profile' => $user->profile ? asset('storage/' . $user->profile) : null,
                'photos' => $photos, // directly include other photos
                'is_verified' => $user->is_verified
            ];
        });

        return response()->json($response);
    }

    public function getUser($id)
{
    $user = User::with('photos')->find($id);
    if (!$user) return response()->json(['error' => true, 'message' => 'User not found'], 404);

    $interests = $this->normalizeInterests($user->interests);

    // Profile picture URL
    $profileUrl = $user->profile ? asset('storage/' . $user->profile) : null;

    // Other uploaded photos
    $photos = $user->photos->map(fn($photo) => [
        'id' => $photo->id,
        'url' => asset('storage/' . $photo->photo_path)
    ]);

    return response()->json([
        'id' => $user->id,
        'fullname' => $user->fullname,
        'username' => $user->username,
        'age' => $user->age,
        'gender' => $user->gender,
        'purpose' => $user->purpose,
        'about' => $user->about,
        'interests' => $interests,
        'profile' => $profileUrl,  // Profile picture
        'photos' => $photos        // Other uploads
    ], 200);
}

    public function search(Request $request)
    {
        $currentUser = $request->user();
        $currentUserId = $currentUser->id;
        $search = $request->input('search');

        $query = User::with('photos')->where('id', '!=', $currentUserId);

        if ($search) {
            $searchLower = strtolower($search);
            $query->where(function ($q) use ($searchLower) {
                $q->whereRaw('LOWER(fullname) LIKE ?', ["%$searchLower%"])
                  ->orWhereRaw('LOWER(username) LIKE ?', ["%$searchLower%"])
                  ->orWhere(fn($subQ) => $subQ->whereJsonContains('interests', $searchLower));
            });
        }

        $users = $query->get();

        $response = $users->map(function ($user) {
            $interests = $this->normalizeInterests($user->interests);
            $photos = $user->photos->map(fn($photo) => asset('storage/' . $photo->photo_path));

            return [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'age' => $user->age,
                'gender' => $user->gender,
                'purpose' => $user->purpose,
                'interests' => $interests,
                'about' => $user->about ?? '',
                'profile' => $user->profile ? asset('storage/' . $user->profile) : null,
                'photos' => $photos,
                'is_verified' => $user->is_verified
            ];
        });

        return response()->json(['success' => true, 'users' => $response]);
    }

    public function getInterests()
    {
        $users = User::pluck('interests')->toArray();
        $allInterests = [];

        foreach ($users as $interests) {
            $decoded = $this->normalizeInterests($interests);
            $allInterests = array_merge($allInterests, $decoded);
        }

        $allInterests = array_unique(array_map(fn($i) => strtolower(trim($i)), $allInterests));
        return response()->json(array_values($allInterests));
    }

    // Change password
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => true, 'message' => 'Current password is incorrect'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['error' => false, 'message' => 'Password updated successfully']);
    }

    // Delete user's account
    public function updateFcmToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);
        $user = Auth::user();
        if (!$user) return response()->json(['message' => 'User not authenticated'], 401);
        $user->fcm_token = $request->fcm_token;
        $user->save();
        return response()->json(['message' => 'FCM token updated successfully']);
    }

    public function destroy(Request $request){
         $request->validate([
            'password' => 'required|string',
            'reason'   => 'nullable|string',
            'confirm'  => 'required|boolean|in:1', // must be true
        ]);

        $user = Auth::user();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password incorrect'
            ], 403);
        }

        $request->user()->tokens()->delete();
        $user->forceDelete();

        return response()->json([
            'success' => true,
            'message' => 'Account permanently deleted'
        ]);
}
}
