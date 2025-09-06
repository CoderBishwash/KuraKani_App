<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Block;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BlockController extends Controller
{
    // Block a user
    public function blockUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'blocked_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => true, 'message' => $validator->errors()->first()], 422);
        }

        $user = Auth::user();
        $blockedId = $request->blocked_id;

        // Get blocker and blocked names
        $blockerName = $user->fullname ?? $user->username ?? 'Unknown';
        $blockedUser = \App\Models\User::find($blockedId);
        $blockedName = $blockedUser ? ($blockedUser->fullname ?? $blockedUser->username ?? 'Unknown') : 'Unknown';

        // Check if already blocked
        if (Block::where('blocker_id', $user->id)->where('blocked_id', $blockedId)->exists()) {
            return response()->json(['error' => true, 'message' => 'User already blocked.']);
        }
    
        // Create block record
        $block = Block::create([
            'blocker_id' => $user->id,
            'blocked_id' => $blockedId,
            'blocker_name' => $blockerName,
            'blocked_name' => $blockedName, // optional if sent from frontend
        ]);

        return response()->json(['error' => false, 'message' => 'User blocked successfully.', 'block' => $block]);
    }

    // Unblock a user
    public function unblockUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'blocked_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => true, 'message' => $validator->errors()->first()], 422);
        }

        $user = Auth::user();
        $blockedId = $request->blocked_id;

        $block = Block::where('blocker_id', $user->id)->where('blocked_id', $blockedId)->first();

        if (!$block) {
            return response()->json(['error' => true, 'message' => 'No such block found.']);
        }

        $block->delete();

        return response()->json(['error' => false, 'message' => 'User unblocked successfully.']);
    }

    // List blocked users for the current user
    public function blockedUsers()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized',
            ], 401);
        }

        $blocked = Block::where('blocker_id', $user->id)
            ->with(['blockedUser:id,fullname,username,email,profile'])
            ->get()
            ->filter(fn($block) => $block->blockedUser) // skip deleted users
            ->map(function ($block) {
                $blockedUser = $block->blockedUser;

                return [
                    'id'       => $blockedUser->id,
                    'fullname' => $blockedUser->fullname ?? $blockedUser->username ?? 'Unknown',
                    'email'    => $blockedUser->email ?? 'Email not available',
                    'profile'  => $blockedUser->profile_url ?? asset('images/default_avatar.png'),
                ];
            })
            ->values();

        return response()->json([
            'error' => false,
            'blocked_users' => $blocked,
        ]);
    }



}
