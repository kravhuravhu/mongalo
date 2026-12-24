<?php

namespace App\Services;

use App\Mail\AdminBaptismNotification;
use App\Mail\AdminContactNotification;
use App\Mail\AdminInviteNotification;
use App\Mail\AdminOrderNotification;
use App\Models\BaptismRequest;
use App\Models\ContactMessage;
use App\Models\InviteRequest;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Mail\AdminEventRegistration;
use App\Models\Event;
use App\Models\EventRegistration;

class AdminNotificationService
{
    protected string $adminEmail;
    protected string $adminName;

    public function __construct()
    {
        $this->adminEmail = config('app.admin_email');
        $this->adminName = config('app.admin_name', 'The Collective Admin');
    }

    /* ─── ORDER NOTIFICATION ─── */
    public function notifyNewOrder(Order $order): void
    {
        try {
            app(NotificationAttemptTracker::class)->send(
                $this->adminEmail, new AdminOrderNotification($order), 'admin_order', 'order', $order->id
            );
            
            Log::info('Admin notified of new order', [
                'order_number' => $order->order_number,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to send admin order notification', [
                'order_number' => $order->order_number,
                'failure_class' => class_basename($e),
            ]);
        }
    }

    /* ─── BAPTISM NOTIFICATION ─── */
    public function notifyNewBaptism(BaptismRequest $baptism): void
    {
        try {
            app(NotificationAttemptTracker::class)->send(
                $this->adminEmail, new AdminBaptismNotification($baptism), 'admin_baptism', 'baptism_request', $baptism->id
            );
            
            Log::info('Admin notified of new baptism request', [
                'baptism_id' => $baptism->id,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to send admin baptism notification', [
                'baptism_id' => $baptism->id,
                'failure_class' => class_basename($e),
            ]);
        }
    }

    /* ─── CONTACT MESSAGE NOTIFICATION ─── */
    public function notifyNewContact(ContactMessage $contactMessage): void
    {
        try {
            $adminEmail = config('app.admin_email');

            if (empty($adminEmail)) {
                throw new \RuntimeException(
                    'Admin email is not configured.'
                );
            }

            app(NotificationAttemptTracker::class)->send(
                $adminEmail, new AdminContactNotification($contactMessage), 'admin_contact', 'contact_message', $contactMessage->id
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send admin contact notification', [
                'message_id' => $contactMessage->id,
                'failure_class' => class_basename($e),
            ]);
        }
    }

    /* ─── INVITE REQUEST NOTIFICATION ─── */
    public function notifyNewInvite(InviteRequest $invite): void
    {
        try {
            app(NotificationAttemptTracker::class)->send(
                $this->adminEmail, new AdminInviteNotification($invite), 'admin_invite', 'invite_request', $invite->id
            );
            
            Log::info('Admin notified of new invite request', [
                'invite_id' => $invite->id,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to send admin invite notification', [
                'invite_id' => $invite->id,
                'failure_class' => class_basename($e),
            ]);
        }
    }

    /* ─── EVENT REGISTRATION NOTIFICATION ─── */
    public function notifyNewEventRegistration(
        EventRegistration $registration,
        Event $event
    ): void {
        try {
            app(NotificationAttemptTracker::class)->send(
                $this->adminEmail, new AdminEventRegistration($registration, $event),
                'admin_event_registration', 'event_registration', $registration->id
            );

            Log::info('Admin notified of new event registration', [
                'registration_id' => $registration->registration_id,
                'event_id' => $event->id,
            ]);
        } catch (Throwable $e) {
            // Never log provider response bodies, recipient addresses or credentials.
            // Numeric codes and configuration validity help diagnose mail rejections.
            $code = $e->getCode();
            Log::error('Failed to send admin event registration notification', [
                'registration_id' => $registration->registration_id,
                'event_id' => $event->id,
                'failure_class' => class_basename($e),
                'provider_code' => is_int($code) && $code >= 400 && $code <= 599 ? $code : null,
                'mail_driver' => config('mail.default'),
                'admin_recipient_valid' => (bool) filter_var($this->adminEmail, FILTER_VALIDATE_EMAIL),
                'sender_valid' => (bool) filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL),
            ]);
        }
    }
}