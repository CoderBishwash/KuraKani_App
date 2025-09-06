<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Matches;
use Illuminate\Support\Facades\Log;
use App\Services\NotificationService;

class MatchController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function sendMatch(Request $request)
    {
        Log::info($request);

        $request->validate([
            'user_id'         => 'required|integer|exists:users,id',
            'matched_user_id' => 'required|integer|exists:users,id',
        ]);

        $matcher = User::find($request->user_id);
        $targetUser = User::find($request->matched_user_id);

        if (!$matcher || !$targetUser) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if ($matcher->id === $targetUser->id) {
            return response()->json(['success' => false, 'message' => 'You cannot like yourself'], 400);
        }

        // Check if like already exists
        $existingLike = Matches::where('user_id', $matcher->id)
            ->where('matched_user_id', $targetUser->id)
            ->first();

        if ($existingLike) {
            return response()->json(['success' => false, 'message' => 'You already liked this user']);
        }

        // Save one-sided like
        Matches::create([
            'user_id'           => $matcher->id,
            'user_name'         => $matcher->username,
            'matched_user_id'   => $targetUser->id,
            'matched_user_name' => $targetUser->username,
        ]);

        // Check if mutual match exists BEFORE sending any notification
        $mutualMatch = Matches::where('user_id', $targetUser->id)
            ->where('matched_user_id', $matcher->id)
            ->first();

        if ($mutualMatch) {
            // Ensure reverse entry exists
            Matches::firstOrCreate([
                'user_id'           => $targetUser->id,
                'user_name'         => $targetUser->username,
                'matched_user_id'   => $matcher->id,
                'matched_user_name' => $matcher->username,
            ]);

            // Notify both users via NotificationService (data-only messages)
            $this->notificationService->sendFcmToUser(
                $targetUser->id,
                'MUTUAL_MATCH',
                ['user_id' => (string) $matcher->id],
                "It’s a Match! 🎉",
                "{$matcher->username} liked you back!"
            );

            $this->notificationService->sendFcmToUser(
                $matcher->id,
                'MUTUAL_MATCH',
                ['user_id' => (string) $targetUser->id],
                "It’s a Match! 🎉",
                "You and {$targetUser->username} are now matched!"
            );

            return response()->json(['success' => true, 'message' => 'Mutual match created!']);
        }

        // If not mutual, send one-sided notification only (data-only)
        $this->notificationService->sendFcmToUser(
            $targetUser->id,
            'NEW_LIKE',
            ['user_id' => (string) $matcher->id],
            "Someone liked you! ❤️",
            "{$matcher->username} liked you!"
        );

        return response()->json(['success' => true, 'message' => 'Like saved, waiting for mutual match']);
    }
}
