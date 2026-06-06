<?php

namespace App\Services\Sms;

use App\Models\Message;

/**
 * Maps raw provider status strings to the 8 simplified customer-facing statuses.
 * Each driver passes its own provider status here so the mapping stays in one place.
 */
class StatusMapper
{
    /** Common provider vocab -> our canonical status. */
    protected static array $map = [
        // sent / accepted / queued at provider
        'queued' => Message::STATUS_SENT,
        'accepted' => Message::STATUS_SENT,
        'acceptd' => Message::STATUS_SENT,   // Broadnet ACCEPTD
        'ates' => Message::STATUS_SENT,      // Broadnet pending
        'pending' => Message::STATUS_SENT,
        'sending' => Message::STATUS_SENT,
        'sent' => Message::STATUS_SENT,
        'submitted' => Message::STATUS_SENT,
        'buffered' => Message::STATUS_SENT,
        'enroute' => Message::STATUS_SENT,
        '0' => Message::STATUS_SENT,        // many HTTP APIs: 0 = OK
        '1' => Message::STATUS_SENT,
        // delivered
        'delivered' => Message::STATUS_DELIVERED,
        'delivrd' => Message::STATUS_DELIVERED, // SMPP DLR
        'read' => Message::STATUS_DELIVERED,
        // undelivered
        'undelivered' => Message::STATUS_UNDELIVERED,
        'undeliv' => Message::STATUS_UNDELIVERED,
        'expired' => Message::STATUS_UNDELIVERED,
        'unknown' => Message::STATUS_UNDELIVERED,
        // failed
        'failed' => Message::STATUS_FAILED,
        'error' => Message::STATUS_FAILED,
        'deleted' => Message::STATUS_FAILED, // Broadnet DELETED
        'rejected' => Message::STATUS_REJECTED,
        'rejectd' => Message::STATUS_REJECTED,
        'blocked' => Message::STATUS_REJECTED,
    ];

    public static function map(?string $providerStatus, string $fallback = Message::STATUS_SENT): string
    {
        if (is_null($providerStatus)) {
            return $fallback;
        }
        $key = strtolower(trim($providerStatus));
        return self::$map[$key] ?? $fallback;
    }
}
