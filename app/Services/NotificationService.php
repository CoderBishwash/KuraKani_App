<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class NotificationService
{
    protected Messaging $messaging;

    public function __construct(Messaging $messaging)
    {
        $this->messaging = $messaging;
    }

    /**
     * Send a Firebase Cloud Message to a specific user
     *
     * @param int $recipientUserId
     * @param string $eventType (e.g., NEW_MATCH, NEW_MESSAGE)
     * @param array $data (extra payload, e.g., match_id, message_id)
     * @param string|null $title (optional notification title)
     * @param string|null $body (optional notification body)
     * @return void
     */
    public function sendFcmToUser(
        int $recipientUserId,
        string $eventType,
        array $data = [],
        ?string $title = null,
        ?string $body = null
    ): void {
        $user = User::find($recipientUserId);

        if (!$user || !$user->fcm_token) {
            return; // User doesn't exist or has no token
        }

        // Merge event type with custom data
        $dataPayload = array_merge(['event_type' => $eventType], $data);

        // Build message as array (avoids deprecated methods)
        $messageArray = [
            'token' => $user->fcm_token,
            'data' => $dataPayload,
        ];

        if ($title && $body) {
            $messageArray['notification'] = [
                'title' => $title,
                'body' => $body,
            ];
        }

        $message = CloudMessage::fromArray($messageArray);

        try {
            $this->messaging->send($message);
        } catch (\Throwable $e) {
            Log::error("FCM send failed to user {$recipientUserId}: " . $e->getMessage());
        }
    }
}
