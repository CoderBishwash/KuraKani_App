<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Report;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    // Report a user
    public function reportUser(Request $request)
    {   
        $request->validate([
            'reported_user_id' => 'required|exists:users,id',
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string',
        ]);

        $report = Report::create([
            'reporter_id' => Auth::id(),               // Logged-in user
            'reported_user_id' => $request->reported_user_id,
            'reason' => $request->reason,
            'details' => $request->details,
        ]);

        return response()->json([
            'message' => 'Report submitted successfully',
            'report' => $report,
        ]);
    }

    // Optional: Report a message (future use)
    public function reportMessage(Request $request)
    {
        $request->validate([
            'reported_message_id' => 'required|exists:messages,id',
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string',
        ]);

        $report = Report::create([
            'reporter_id' => Auth::id(),
            'reported_message_id' => $request->reported_message_id,
            'reason' => $request->reason,
            'details' => $request->details,
        ]);

        return response()->json([
            'message' => 'Message report submitted successfully',
            'report' => $report,
        ]);
    }
}
