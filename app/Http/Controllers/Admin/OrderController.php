<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\FreeResourceBatchCollection;
use App\Models\Order;
use App\Models\CollectionBatch;
use App\Mail\OrderShipped;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        // New page uses Livewire. Preserve the legacy AJAX response for callers
        // that still depend on the existing JSON/table fragment contract.
        if (!$request->ajax()) {
            return view('admin.orders.livewire-index');
        }

        $query = Order::query()->with(['book', 'items.book', 'collectionBatch']);

        /* ─── SEARCH ─── */
        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', '%' . $search . '%')
                    ->orWhere('buyer_name', 'like', '%' . $search . '%')
                    ->orWhere('buyer_email', 'like', '%' . $search . '%')
                    ->orWhere('collection_location', 'like', '%' . $search . '%')
                    ->orWhereHas('book', function($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('items', function($itemQuery) use ($search) {
                        $itemQuery->where('title', 'like', '%' . $search . '%');
                    });
            });
        }

        /* ─── FILTER BY STATUS ─── */
        if ($request->status && in_array($request->status, ['pending', 'paid', 'failed', 'refunded', 'free'])) {
            $query->where('payment_status', $request->status);
        }

        if ($request->delivery === 'hardcopy') {
            $query->where('delivery_type', 'hardcopy');
        }
        if ($request->fulfillment) {
            $query->where('fulfillment_status', $request->fulfillment);
        }
        if ($request->type === 'free_request') {
            $query->whereIn('order_type', ['free_request', 'mixed']);
        }

        /* ─── SORT BY LATEST ─── */
        $query->orderBy('created_at', 'desc');

        $orders = $query->paginate(20);

        /* ─── GET COUNTS FOR DISPLAY ─── */
        $pendingCount = Order::where('payment_status', 'pending')->count();
        $paidCount = Order::where('payment_status', 'paid')->count();
        $failedCount = Order::where('payment_status', 'failed')->count();
        $refundedCount = Order::where('payment_status', 'refunded')->count();
        $totalOrders = Order::count();
        $totalRevenue = Order::where('payment_status', 'paid')->sum('amount');
        $awaitingShipmentCount = Order::whereIn('fulfillment_status', [
            'awaiting_shipment',
            'awaiting_address',
        ])->count();
        $awaitingCollectionCount = Order::where('fulfillment_status', 'awaiting_collection')->count();

        /* ─── AJAX REQUEST ─── */
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.orders._table', compact('orders'))->render(),
                'total' => $orders->total(),
                'pagination' => $orders->hasPages() ? $orders->links()->render() : '',
            ]);
        }

        return view('admin.orders.index', compact(
            'orders',
            'pendingCount',
            'paidCount',
            'failedCount',
            'refundedCount',
            'totalOrders',
            'totalRevenue',
            'awaitingShipmentCount',
            'awaitingCollectionCount'
        ));
    }

    public function show(Order $order)
    {
        $order->load(['book', 'items.book', 'collectionBatch']);
        return view('admin.orders.show', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'payment_status' => 'required|in:pending,paid,failed,refunded,free',
        ]);

        $oldStatus = $order->payment_status;
        $newStatus = $request->payment_status;

        // The admin dropdown cannot execute or verify provider refunds. A payment
        // reference, an admin assertion, or a redirect is not refund evidence.
        // Fail closed until an independently verified provider reconciliation
        // flow is introduced. Preserve previously recorded refunds unchanged.
        if ($newStatus === 'refunded' || $oldStatus === 'refunded') {
            Log::warning('Unverified admin refund status change blocked', [
                'order_number' => $order->order_number,
                'admin_id' => session('admin_id'),
                'previous_status' => $oldStatus,
                'requested_status' => $newStatus,
            ]);

            $message = 'Refunds must be completed and independently verified with the payment provider. '
                . 'This admin form cannot issue or confirm a refund; the order status was not changed.';

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'status' => $oldStatus,
                ], 422);
            }

            return back()->with('error', $message);
        }

        if ($order->isFreeRequest() && $newStatus === 'paid') {
            return back()->with('error', 'Free requests cannot be marked as paid.');
        }

        if ($newStatus === 'failed'
            && in_array($order->fulfillment_status, ['shipped', 'delivered', 'ready_for_collection', 'collected'], true)) {
            return back()->with('error', 'This order has already entered fulfillment. Review the exception before changing payment status.');
        }

        $order->update([
            'payment_status' => $newStatus,
        ]);

        Log::info('Order status updated by admin', [
            'order_number' => $order->order_number,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully!',
                'status' => $newStatus,
                'old_status' => $oldStatus,
            ]);
        }

        return redirect()->route('admin.orders.index')
            ->with('success', 'Order status updated successfully!');
    }

    public function destroy(Order $order, Request $request)
    {
        $orderNumber = $order->order_number;
        $order->delete();

        Log::info('Order deleted by admin', [
            'order_number' => $orderNumber,
            'admin_id' => session('admin_id'),
            'admin_name' => session('admin_name'),
            'ip' => $request->ip(),
        ]);

        return redirect()->route('admin.orders.index')
            ->with('success', 'Order deleted successfully!');
    }

    /* ─── MARK AS SHIPPED ─── */
    public function markShipped(Request $request, Order $order)
    {
        $request->validate([
            'tracking_number' => 'nullable|string|max:120',
        ]);

        if (!$order->isHardcopy()) {
            return back()->with('error', 'This order is not a hard copy order.');
        }

        if ($order->payment_status !== 'paid') {
            return back()->with('error', 'Cannot ship an unpaid order.');
        }

        $order->update([
            'fulfillment_status' => 'shipped',
            'tracking_number'    => $request->tracking_number,
            'shipped_at'         => now(),
        ]);

        // ─── EMAIL THE BUYER (non-blocking) ───
        try {
            app(\App\Services\NotificationAttemptTracker::class)->send(
                $order->buyer_email, new OrderShipped($order), 'order_shipped', 'order', $order->id
            );
        } catch (\Throwable $e) {
            \Log::error('Failed to send OrderShipped email', [
                'order_number' => $order->order_number,
                'failure_class' => class_basename($e),
            ]);
        }

        Log::info('Order marked as shipped', [
            'order_number'    => $order->order_number,
            'tracking_number' => $request->tracking_number,
            'admin_id'        => session('admin_id'),
            'admin_name'      => session('admin_name'),
            'ip'              => $request->ip(),
        ]);

        return back()->with('success', 'Order marked as shipped.');
    }

    /* ─── FREE RESOURCE COLLECTION REQUESTS & BATCH DISPATCH ─── */
    public function collections(Request $request)
    {
        // Livewire owns normal page rendering; the legacy controller remains
        // available for existing AJAX callers and the locked batch send action.
        if (!$request->ajax()) {
            return view('admin.orders.livewire-collections');
        }

        $query = Order::with(['book', 'items.book', 'collectionBatch'])
            ->where(function ($q) {
                $q->whereIn('fulfillment_status', ['awaiting_collection', 'ready_for_collection', 'collected'])
                    ->orWhereNotNull('collection_batch_id')
                    ->orWhere(function ($free) {
                        $free->where('order_type', 'free_request')
                            ->where('delivery_type', 'hardcopy');
                    });
            });

        $batchState = $request->get('state', 'all');
        if ($batchState === 'pending') {
            $query->whereNull('batch_notified_at');
        } elseif ($batchState === 'sent') {
            $query->whereNotNull('batch_notified_at');
        }

        if ($request->filled('location')) {
            $loc = $request->location;
            $query->where('collection_location', 'like', '%' . $loc . '%');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%' . $search . '%')
                    ->orWhere('buyer_name', 'like', '%' . $search . '%')
                    ->orWhere('buyer_email', 'like', '%' . $search . '%')
                    ->orWhere('collection_location', 'like', '%' . $search . '%')
                    ->orWhereHas('items', fn ($iq) => $iq->where('title', 'like', '%' . $search . '%'));
            });
        }

        // Unbatched requests first, then completed/notified batches below
        $requests = $query->orderByRaw('batch_notified_at IS NOT NULL ASC')
            ->orderByDesc('created_at')
            ->paginate(30);

        $pendingCount = Order::eligibleForCollectionBatch()->count();
        $batchedCount = Order::whereNotNull('batch_notified_at')->count();

        $locations = Order::whereNotNull('collection_location')
            ->where('collection_location', '!=', '')
            ->distinct()
            ->pluck('collection_location');

        $batches = CollectionBatch::orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('admin.orders.collections', compact(
            'requests',
            'pendingCount',
            'batchedCount',
            'locations',
            'batches',
            'batchState'
        ));
    }

    public function sendCollectionBatch(Request $request)
    {
        $data = $request->validate([
            'order_ids'       => 'required|array|min:1|max:100',
            'order_ids.*'     => 'required|integer|distinct|exists:orders,id',
            'location'        => 'required|string|max:255',
            'collection_date' => 'nullable|date',
            'collection_time' => 'required|string|max:120',
            'instructions'    => 'nullable|string|max:1000',
        ]);
        $ids = array_map('intval', $data['order_ids']);

        // Lock selected rows so another operator cannot batch the same request.
        [$batch, $orders] = DB::transaction(function () use ($data, $ids) {
            $orders = Order::query()->with(['items.book', 'book'])
                ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            if ($orders->count() !== count($ids)
                || $orders->contains(static fn (Order $order) => !$order->isEligibleForCollectionBatch())) {
                throw ValidationException::withMessages([
                    'order_ids' => 'Select only free-resource hardcopy requests awaiting collection that have not been notified. Reload the page and try again.',
                ]);
            }

            $batch = CollectionBatch::create([
                'location'          => $data['location'],
                'collection_date'   => $data['collection_date'] ?? null,
                'collection_time'   => $data['collection_time'],
                'instructions'      => $data['instructions'] ?? 'Please come and collect your requested books at the location and time above.',
                'recipients_count'  => 0,
                'sent_at'           => now(),
                'sent_by_admin_id'  => session('admin_id'),
            ]);

            // Reserve requests, then notify using the existing branded email view.
            Order::whereIn('id', $ids)->update([
                'collection_batch_id' => $batch->id,
                'fulfillment_status'  => 'ready_for_collection',
                'batch_notified_at'   => null,
            ]);
            return [$batch, $orders];
        });

        $sent = 0;
        foreach ($orders as $order) {
            try {
                app(\App\Services\NotificationAttemptTracker::class)->send(
                    $order->buyer_email, new FreeResourceBatchCollection($order, $batch),
                    'collection_ready', 'order', $order->id
                );
                $order->update(['batch_notified_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                // Leave failed notifications selectable for a later retry.
                $order->update([
                    'collection_batch_id' => null,
                    'fulfillment_status' => 'awaiting_collection',
                    'batch_notified_at' => null,
                ]);
                Log::warning('Collection batch notification failed', [
                    'batch_id' => $batch->id,
                    'order_id' => $order->id,
                ]);
            }
        }
        $batch->update(['recipients_count' => $sent]);

        Log::info('Collection batch notifications processed', [
            'batch_id' => $batch->id,
            'requested' => $orders->count(),
            'delivered_to_mailer' => $sent,
            'admin_id' => session('admin_id'),
        ]);

        $failed = $orders->count() - $sent;
        return redirect()->route('admin.orders.collections')
            ->with($failed ? 'warning' : 'success',
                "Batch {$batch->batch_code}: {$sent} email(s) accepted by the mailer; {$failed} request(s) remain pending.");
    }

    public function markCollected(Request $request, Order $order)
    {
        if (!in_array($order->payment_status, ['paid', 'free'], true)) {
            return back()->with('error', 'Cannot mark an unpaid or failed order as collected.');
        }
        if ($order->fulfillment_status !== 'ready_for_collection'
            || $order->collection_batch_id === null || $order->batch_notified_at === null) {
            return back()->with('error', 'A confirmed collection notice is required before handover.');
        }

        $order->update([
            'fulfillment_status' => 'collected',
            'delivered_at'       => now(),
        ]);

        return back()->with('success', 'Order marked as collected.');
    }

    public function refreshDownloadLink(Order $order)
    {
        $expiresAt = now()->addHours(max(1, (int) config('downloads.lifetime_hours', 168)));

        DB::transaction(function () use ($order, $expiresAt) {
            $order->update([
                'download_token' => Str::random(64),
                'expires_at' => $expiresAt,
            ]);

            foreach ($order->items()->where('edition', 'digital')->get() as $item) {
                $item->update(['download_token' => Str::random(64)]);
            }
        });

        return back()->with('success', 'Download links rotated and re-enabled until ' . $expiresAt->format('M d, Y g:i A') . '.');
    }

    public function revokeDownloadLink(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order->update([
                'download_token' => Str::random(64),
                'expires_at' => now(),
            ]);

            foreach ($order->items()->where('edition', 'digital')->get() as $item) {
                $item->update(['download_token' => Str::random(64)]);
            }
        });

        return back()->with('success', 'Download links revoked.');
    }

    /* ─── MARK AS DELIVERED ─── */
    public function markDelivered(Request $request, Order $order)
    {
        if ($order->fulfillment_status !== 'shipped') {
            return back()->with('error', 'Order has not been marked as shipped yet.');
        }

        if ($order->payment_status !== 'paid') {
            return back()->with('error', 'Cannot deliver an order unless payment is still confirmed as paid.');
        }

        $order->update([
            'fulfillment_status' => 'delivered',
            'delivered_at'       => now(),
        ]);

        Log::info('Order marked as delivered', [
            'order_number' => $order->order_number,
            'admin_id'     => session('admin_id'),
            'admin_name'   => session('admin_name'),
            'ip'           => $request->ip(),
        ]);

        return back()->with('success', 'Order marked as delivered.');
    }
}