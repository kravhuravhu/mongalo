<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\BaptismRequest;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\InviteRequest;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

final class AdminOperationsOverview
{
    public function isFullAdmin(Admin $admin): bool
    {
        return $admin->is_active && in_array($admin->role, ['admin', 'super_admin'], true);
    }

    /** Each role sees only the queues it may manage. No customer PII is returned. */
    public function cards(Admin $admin): array
    {
        if (!$admin->is_active) {
            return [];
        }

        $full = $this->isFullAdmin($admin);
        $cards = [];
        $add = static function (string $label, int $count, string $route, string $icon, string $hint, array $parameters = []) use (&$cards): void {
            $cards[] = compact('label', 'count', 'route', 'icon', 'hint', 'parameters');
        };

        if ($full || $admin->role === 'orders_manager') {
            $add('Shipments waiting 48h+', Order::query()
                ->where('payment_status', 'paid')->where('delivery_type', 'hardcopy')
                ->whereIn('fulfillment_status', ['awaiting_shipment', 'awaiting_address'])
                ->where('created_at', '<=', now()->subHours(48))->count(),
                'admin.orders.index', 'truck', 'Paid hardcopies needing attention', ['fulfillment' => 'overdue_shipment']);
            $add('Free collections to schedule', Order::query()
                ->where('order_type', 'free_request')->where('delivery_type', 'hardcopy')
                ->whereIn('payment_status', ['paid', 'free'])
                ->where('fulfillment_status', 'awaiting_collection')
                ->whereNull('collection_batch_id')->whereNull('batch_notified_at')->count(),
                'admin.orders.collections', 'box-open', 'Eligible requests awaiting a batch');
            $add('Collection pickup overdue 48h+', Order::query()
                ->where('fulfillment_status', 'ready_for_collection')
                ->whereNotNull('batch_notified_at')
                ->where('batch_notified_at', '<=', now()->subHours(48))->count(),
                'admin.orders.collections', 'clock', 'Not yet marked collected');
        }

        if ($full || $admin->role === 'content_editor') {
            $add('Upcoming event programs', Event::live()->count(),
                'admin.events.index', 'calendar', 'Live events and recurring programs');
            $add('Registrations in last 7 days', EventRegistration::query()
                ->where('created_at', '>=', now()->subDays(7))
                ->whereNotIn('payment_status', ['failed', 'refunded', 'cancelled'])->count(),
                'admin.events.index', 'users', 'Excludes cancelled and failed bookings');
        }

        if ($full || $admin->role === 'support_staff') {
            $add('Unread messages', ContactMessage::where('status', 'unread')->count(),
                'admin.messages', 'envelope', 'Customer enquiries awaiting review');
            $add('Pending invitations', InviteRequest::where('status', 'pending')->count(),
                'admin.invites', 'handshake', 'Invitation requests to review');
            $add('Pending baptism requests', BaptismRequest::where('status', 'pending')->count(),
                'admin.baptisms', 'water', 'Requests needing follow-up');
        }

        if ($full) {
            // Notification schema is deployed separately; do not break dashboard before it exists.
            try {
                $failures = DB::table('notification_attempts')->where('status', 'failed')
                    ->where('created_at', '>=', now()->subDays(7))->count();
                $add('Mail send failures (7d)', $failures,
                    'admin.notifications.index', 'exclamation-triangle', 'Transport failures, not inbox delivery reports');
            } catch (Throwable) {
                // The report page explains installation requirements when SQL is missing.
            }
        }

        return $cards;
    }
}
