<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Records mail transport acceptance, never inbox delivery.
 * Audit writes are best effort and must not change mail or business outcomes.
 */
final class NotificationAttemptTracker
{
    public function send(
        string $address,
        Mailable $message,
        string $category,
        ?string $entityType = null,
        ?int $entityId = null
    ): void {
        $accepted = false;
        $failureClass = null;

        try {
            Mail::to($address)->send($message);
            $accepted = true;
        } catch (Throwable $exception) {
            $failureClass = substr(class_basename($exception), 0, 100);
            throw $exception;
        } finally {
            try {
                DB::table('notification_attempts')->insert([
                    'category' => substr($category, 0, 60),
                    'entity_type' => $entityType ? substr($entityType, 0, 40) : null,
                    'entity_id' => $entityId,
                    'status' => $accepted ? 'accepted' : 'failed',
                    'failure_class' => $failureClass,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (Throwable) {
                // No recipient, token, body or transport error is written to logs.
                Log::warning('Notification attempt could not be recorded', ['category' => $category]);
            }
        }
    }
}
