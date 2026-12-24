<div class="orders-index" wire:poll.25s.visible>
    <div class="orders-index__header">
        <div class="orders-index__search">
            <div class="orders-index__search-form">
                <i class="fas fa-search" aria-hidden="true"></i>
                <label for="liveOrdersSearch" class="sr-only">Search orders</label>
                <input type="search" id="liveOrdersSearch" wire:model.live.debounce.500ms="search"
                    placeholder="Search order number, buyer, email or book..." maxlength="100"
                    autocomplete="off" aria-label="Search orders">
                @if($search !== '')
                    <button type="button" class="btn btn--secondary btn--sm" wire:click="clearFilters">
                        <i class="fas fa-times" aria-hidden="true"></i> Clear
                    </button>
                @endif
            </div>
            <span class="orders-index__search-hint">Search and filters update without leaving the page.</span>
        </div>
        <div class="orders-index__actions">
            <a href="{{ route('admin.orders.collections') }}" class="btn btn--primary">
                <i class="fas fa-box-open" aria-hidden="true"></i> Free Collections ({{ $stats['awaiting_collection'] }})
            </a>
            <a href="{{ route('admin.export.orders') }}" class="btn btn--success">
                <i class="fas fa-download" aria-hidden="true"></i> Export CSV
            </a>
        </div>
    </div>

    <div class="orders-index__stats">
        <div class="orders-index__stat"><span class="orders-index__stat-number">{{ $stats['total'] }}</span><span class="orders-index__stat-label">Total Orders</span></div>
        <div class="orders-index__stat"><span class="orders-index__stat-number">R{{ number_format($stats['revenue'], 2) }}</span><span class="orders-index__stat-label">Total Revenue</span></div>
        <div class="orders-index__stat orders-index__stat--pending"><span class="orders-index__stat-number">{{ $stats['pending'] }}</span><span class="orders-index__stat-label">Pending</span></div>
        <div class="orders-index__stat orders-index__stat--paid"><span class="orders-index__stat-number">{{ $stats['paid'] }}</span><span class="orders-index__stat-label">Paid</span></div>
        <div class="orders-index__stat orders-index__stat--failed"><span class="orders-index__stat-number">{{ $stats['failed'] }}</span><span class="orders-index__stat-label">Failed</span></div>
        <div class="orders-index__stat orders-index__stat--refunded"><span class="orders-index__stat-number">{{ $stats['refunded'] }}</span><span class="orders-index__stat-label">Refunded</span></div>
        <div class="orders-index__stat orders-index__stat--awaiting-shipment"><span class="orders-index__stat-number">{{ $stats['awaiting_shipment'] }}</span><span class="orders-index__stat-label">Awaiting Shipment</span></div>
    </div>

    <div class="orders-index__filters" role="group" aria-label="Order filters">
        @foreach($filters as $key => $label)
            <button type="button" wire:key="order-filter-{{ $key }}" wire:click="setFilter('{{ $key }}')"
                aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                class="orders-index__filter {{ $filter === $key ? 'orders-index__filter--active' : '' }}">
                {{ $label }}
            </button>
        @endforeach
        @if($filter !== 'all' || $search !== '')
            <button type="button" wire:click="clearFilters" class="orders-index__filter orders-index__filter--clear">
                <i class="fas fa-times" aria-hidden="true"></i> Clear filters
            </button>
        @endif
    </div>

    <div wire:loading.delay wire:target="search,filter,setFilter,clearFilters,gotoPage,nextPage,previousPage" role="status" aria-live="polite"
        style="margin-bottom:10px;color:var(--muted);font-size:0.85rem;">
        <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Updating orders...
    </div>
    <p class="orders-index__search-hint" aria-live="polite">
        {{ number_format($orders->total()) }} matching orders. Refreshes every 25 seconds while visible.
    </p>

    <div class="table-wrap" wire:loading.class="opacity-60">
        <table>
            <thead>
                <tr>
                    <th scope="col" style="width:40px;">#</th>
                    <th scope="col">Order Number</th>
                    <th scope="col">Book</th>
                    <th scope="col">Delivery Type</th>
                    <th scope="col">Buyer</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                    <th scope="col" style="width:100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @include('admin.orders._table')
            </tbody>
        </table>
    </div>
    <div class="pagination-container">
        {{ $orders->links() }}
    </div>
</div>
