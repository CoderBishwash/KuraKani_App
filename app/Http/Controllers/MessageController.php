<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    /**
     * 1️⃣ Send a message (authenticated)
     */
    public function send(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'image_url' => 'nullable|string',
        ]);

        /** @var User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $imageUrl = null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('messages', 'public');
            $imageUrl = Storage::url($path);
        }

        if ($request->filled('image_url')) {
            $imageUrl = $request->image_url;
        }

        if (empty($request->message) && !$imageUrl) {
            return response()->json(['error' => 'Message or image is required'], 422);
        }

        // ---------------- CREATE MESSAGE ----------------
        $message = $user->sentMessages()->create([
            'receiver_id' => $request->receiver_id,
            'message' => $request->message ?? '',
            'image_url' => $imageUrl,
            'is_read' => false,
        ]);

        // ---------------- FCM NOTIFICATION (Data-only) ----------------
        try {
            $receiver = User::find($request->receiver_id);
            if ($receiver && $receiver->fcm_token) {
                app(\App\Services\NotificationService::class)->sendFcmToUser(
                    $receiver->id,
                    'NEW_MESSAGE',
                    [
                        'message_id' => $message->id,
                        'sender_id'  => $user->id,
                    ],
                    $user->username ?? $user->fullname ?? 'New Message',
                    $message->message ?: 'Sent an image'
                );
            }
        } catch (\Throwable $e) {
            Log::error('FCM failed for message ' . $message->id . ': ' . $e->getMessage());
            // Do NOT block message creation if FCM fails
        }

        return response()->json($message, 201);
    }

    /**
     * 2️⃣ Fetch messages between current user and another user
     */
    public function getMessages($userId)
    {
        if (!is_numeric($userId)) {
            return response()->json(['error' => 'Invalid user ID'], 400);
        }

        /** @var User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $userId = (int) $userId;

        $messages = Message::where(function ($q) use ($user, $userId) {
            $q->where('sender_id', $user->id)
              ->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($user, $userId) {
            $q->where('sender_id', $userId)
              ->where('receiver_id', $user->id);
        })->orderBy('created_at')->get();

        // Mark as read
        Message::where('sender_id', $userId)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    /**
     * 3️⃣ Get users the current user has chatted with
     */
    public function getChatUsers()
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$user) {
            return response()->json([], 401);
        }

        $chatUserIds = $user->sentMessages()->pluck('receiver_id')
            ->merge($user->receivedMessages()->pluck('sender_id'))
            ->unique()
            ->values();

        if ($chatUserIds->isEmpty()) {
            return response()->json([]);
        }

        $chatUsers = User::with('photos')->whereIn('id', $chatUserIds)->get();

        $chatUsers = $chatUsers->map(function ($chatUser) use ($user) {
            if (!is_array($chatUser->interests)) {
                $chatUser->interests = !empty($chatUser->interests)
                    ? explode(',', (string)$chatUser->interests)
                    : [];
            }

            $chatUser->unread_count = Message::where('sender_id', $chatUser->id)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();

            $chatUser->profile_url = $chatUser->getProfileUrlAttribute();

            return $chatUser;
        });

        return response()->json($chatUsers);
    }

    /**
     * 4️⃣ Search users by name/username
     */
    public function searchUsers(Request $request)
    {
        $currentUser = $request->user();
        if (!$currentUser) {
            return response()->json([], 401);
        }

        $search = trim($request->query('search'));

        $query = User::with('photos')->where('id', '!=', $currentUser->id);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('fullname', 'like', "%$search%")
                  ->orWhere('username', 'like', "%$search%");
            });
        }

        $users = $query->get()->map(function ($user) {
            if (!is_array($user->interests)) {
                $user->interests = !empty($user->interests)
                    ? explode(',', (string)$user->interests)
                    : [];
            }
            $user->unread_count = 0;
            return $user;
        });

        return response()->json($users);
    }

    /**
     * 5️⃣ Upload chat image
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        /** @var User $user */
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $path = $request->file('photo')->store('messages', 'public');
        $url = Storage::url($path);

        return response()->json(['url' => $url], 201);
    }
}
