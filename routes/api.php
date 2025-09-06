<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FaceVerificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchesController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\PremiumController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('user/register',[AuthController::class,'register']);
Route::post('user/login',[AuthController::class,'login'])->name('login');
Route::post('/password/send-otp',[AuthController::class,'sendResetOtp']);
Route::post('/password/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function(){
    Route::post('/profile/setup', [AuthController::class, 'completeProfile']);
    Route::get('/me',[AuthController::class,'me']);
    Route::get('/logout', [AuthController::class, 'logout']);
    Route::post('/profile/create', [UserController::class, 'createProfile']);
    Route::post('/profile/verify', [FaceVerificationController::class, 'verifyGender']);
    Route::get('user/profile',[UserController::class,'showProfile']);
    Route::post('/profile/update',[UserController::class,'updateProfile']);
    Route::post('/user/profilephoto',[UserController::class,'uploadProfilePhoto']);
    Route::post('/profile/photos', [UserController::class, 'uploadPhoto']);
    Route::delete('/profile/photos/{id}', [UserController::class, 'deletePhoto']);
    Route::get('/photos',[UserController::class,'getPhotos']);
    Route::get('/users/others',[UserController::class,'otherUsers']); //for home page
    Route::get('users/{id}', [UserController::class, 'getUser']); //for single user details 
    Route::get('/search/users',[UserController::class,'search']); //search users name
    Route::post('user/changepassword',[UserController::class,'changePassword']);
    Route::delete('/delete/account',[UserController::class,'destroy']);

    Route::post('/premium/subscribe', [PremiumController::class, 'subscribe']);
    Route::get('/premium/status', [PremiumController::class, 'status']);
    Route::post('/premium/esewa/checkout', [PremiumController::class, 'esewaCheckout']);
    Route::match(['get', 'post'], '/premium/esewa/verify', [PremiumController::class, 'esewaVerify'])
    ->name('premium.esewa.verify');

});

// message and search users in chat
Route::middleware('auth:sanctum')->group(function () {
    
    // Send a message to a user
    Route::post('messages/send', [MessageController::class, 'send']);

    // Fetch messages between current user and another user
    Route::get('/messages/{userId}', [MessageController::class, 'getMessages'])
        ->whereNumber('userId'); // ✅ Enforces numeric userId

    // Get all users the current user has chatted with 
    Route::get('messages', [MessageController::class, 'getChatUsers']);

    // Search users by name/username (for the search dropdown)
    Route::get('messages/search', [MessageController::class, 'searchUsers']);

    // Upload image for chat message
    Route::post('messages/upload-image',[MessageController::class,'uploadImage']);
});


// Match Notifications
Route::middleware('auth:sanctum')->post('/update-fcm-token', [UserController::class, 'updateFcmToken']);

Route::middleware('auth:sanctum')->post('/match', [MatchController::class, 'sendMatch']);

Route::get('/matches', [MatchesController::class, 'index']);

// Reports
Route::middleware('auth:sanctum')->group(function () {
    // Report a user
    Route::post('report/user', [ReportController::class, 'reportUser']);
    
    // Report a message
    Route::post('report/message', [ReportController::class, 'reportMessage']);
});

// Blocking a user
Route::middleware('auth:sanctum')->group(function () {
    // Block a user
    Route::post('/block', [BlockController::class, 'blockUser']);

    // Unblock a user
    Route::post('/unblock', [BlockController::class, 'unblockUser']);

    // Get list of blocked users
    Route::get('/blocked-users', [BlockController::class, 'blockedUsers']);
});

// Message notifications
Route::get('notifications/users/{id}', [UserController::class, 'getUserById']);