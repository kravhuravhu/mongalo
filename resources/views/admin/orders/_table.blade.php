@forelse($orders as $order)
    <tr wire:key="order-row-{{ $order->id }}" class="{{ $order->isBatched() ? 'order-row--batched' : '' }}">
        <td>{{ $orders->firstItem() + $loop->index }}</td>
        <td>
            <span style="font-family: monospace; font-weight: 600; font-size: 0.85rem; color: var(--ink);">
                {{ $order->order_number }}
            </span>
        </td>
        <td>
            @if($order->items->count() > 1)
                <strong style="color: var(--ink);">{{ $order->items->first()->title }} (+{{ $order->items->count() - 1 }} more)</strong>
            @else
                <strong style="color: var(--ink);">{{ $order->items->first()->title ?? ($order->book->title ?? 'N/A') }}</strong>
            @endif
            @if($order->collection_location)
                <span style="display:block; font-size:0.75rem; color:var(--muted);"><i class="fas fa-map-marker-alt"></i> {{ $order->collection_location }}</span>
            @endif
        </td>
        <td>
            @if($order->isHardcopy())
                <span class="badge badge-featured">
                    <i class="fas fa-truck"></i> Hard copy
                </span>
            @else
                <span class="badge badge-read">
                    <i class="fas fa-download"></i> Digital
                </span>
            @endif
        </td>
        <td>
            <div class="orders-index__buyer">
                <strong>{{ $order->buyer_name }}</strong>
                <a href="mailto:{{ $order->buyer_email }}" style="color: var(--muted); text-decoration: none; font-size: 0.8rem; display: block;">
                    {{ $order->buyer_email }}
                </a>
                @if($order->buyer_phone)
                    <a href="tel:{{ $order->buyer_phone }}" style="color: var(--muted); text-decoration: none; font-size: 0.75rem;">
                        <i class="fas fa-phone"></i> {{ $order->buyer_phone }}
                    </a>
                @endif
            </div>
        </td>
        <td>
            <span style="font-weight: 700; color: var(--gold);">
                {{ $order->amount > 0 ? 'R' . number_format($order->amount, 2) : 'Free' }}
            </span>
        </td>
        <td>
            <span class="badge badge-{{ $order->payment_status }}">
                {{ ucfirst($order->payment_status) }}
            </span>
            @if($order->isBatched())
                <span class="badge badge-completed" style="margin-top:4px; display:inline-block;">Batch Sent</span>
            @endif
        </td>
        <td>
            <span style="font-size: 0.8rem; color: var(--muted);">
                {{ $order->created_at->format('M d, Y g:i A') }}
            </span>
        </td>
        <td>
            <div class="orders-index__actions-cell">
                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn--primary btn--sm" title="View">
                    <i class="fas fa-eye"></i>
                </a>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" style="text-align: center; color: var(--muted); padding: 48px;">
            <i class="fas fa-shopping-cart" style="font-size: 2rem; display: block; margin-bottom: 16px; opacity: 0.3;"></i>
            No orders found.
        </td>
    </tr>
@endforelse