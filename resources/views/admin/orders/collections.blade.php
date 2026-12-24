@extends('admin.layouts.admin')

@section('title', 'Free Book Collections | ' . env('PROJECT_NAME', 'The Collective'))
@section('page-title', 'Free Book Collections')
@section('breadcrumb', 'Orders / Free Collections')

@section('content')

@if($errors->any())
    <div class="flash-message flash-message--error" role="alert">{{ $errors->first() }}</div>
@endif
<div class="orders-index orders-collections">
    {{-- ─── HEADER & FILTERS ─── --}}
    <div class="orders-index__header">
        <form method="GET" action="{{ route('admin.orders.collections') }}" class="orders-collections__filter-bar">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, book, reference..." class="orders-collections__input">
            <select name="location" class="orders-collections__select" onchange="this.form.submit()">
                <option value="">All requested locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc }}" {{ request('location') === $loc ? 'selected' : '' }}>{{ $loc }}</option>
                @endforeach
            </select>
            <input type="hidden" name="state" value="{{ $batchState }}">
            <button type="submit" class="btn btn--primary btn--sm"><i class="fas fa-filter"></i> Filter</button>
            @if(request('search') || request('location') || $batchState !== 'all')
                <a href="{{ route('admin.orders.collections') }}" class="btn btn--secondary btn--sm">Reset</a>
            @endif
        </form>
        <div class="orders-index__actions">
            <button type="button" class="btn btn--secondary btn--sm" id="toggleBlurBtn">
                <i class="fas fa-eye"></i> Toggle Blur on Completed
            </button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn--secondary btn--sm">
                <i class="fas fa-arrow-left"></i> All Orders
            </a>
        </div>
    </div>

    {{-- ─── STATUS PILLS ─── --}}
    <div class="orders-index__filters">
        <a href="{{ route('admin.orders.collections', array_merge(request()->except('page'), ['state' => 'all'])) }}"
           class="orders-index__filter {{ $batchState === 'all' ? 'orders-index__filter--active' : '' }}">
            All ({{ $pendingCount + $batchedCount }})
        </a>
        <a href="{{ route('admin.orders.collections', array_merge(request()->except('page'), ['state' => 'pending'])) }}"
           class="orders-index__filter {{ $batchState === 'pending' ? 'orders-index__filter--active' : '' }}">
            Pending / New ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.orders.collections', array_merge(request()->except('page'), ['state' => 'sent'])) }}"
           class="orders-index__filter {{ $batchState === 'sent' ? 'orders-index__filter--active' : '' }}">
            Notified / Done ({{ $batchedCount }})
        </a>
    </div>

    {{-- ─── BATCH COLLECTION COMPOSER ─── --}}
    <form method="POST" action="{{ route('admin.orders.collections.send-batch') }}" id="batchCollectionForm">
        @csrf
        <div class="orders-collections__composer">
            <div class="orders-collections__composer-head">
                <h3><i class="fas fa-bullhorn"></i> Send Collection Batch Notification</h3>
                <span>Select pending requests below, enter where &amp; when to collect, and notify everyone in one batch.</span>
            </div>

            <div class="orders-collections__composer-grid">
                <div class="form-group">
                    <label for="batch_location">Collection Location <span class="required">*</span></label>
                    <input type="text" name="location" id="batch_location" required placeholder="e.g. Sandton Community Centre, Main Foyer" value="{{ old('location') }}">
                </div>
                <div class="form-group">
                    <label for="batch_date">Collection Date</label>
                    <input type="date" name="collection_date" id="batch_date" value="{{ old('collection_date') }}">
                </div>
                <div class="form-group">
                    <label for="batch_time">Collection Time <span class="required">*</span></label>
                    <input type="text" name="collection_time" id="batch_time" required placeholder="e.g. 11:00 AM - 1:00 PM" value="{{ old('collection_time') }}">
                </div>
            </div>

            <div class="form-group" style="margin-top: 12px;">
                <label for="batch_instructions">Come &amp; Collect Instructions</label>
                <textarea name="instructions" id="batch_instructions" rows="2" placeholder="Come and collect your books at the welcome desk. Bring your reference number.">{{ old('instructions') }}</textarea>
            </div>

            <div class="orders-collections__composer-foot">
                <label class="orders-collections__select-all">
                    <input type="checkbox" id="selectAllPending"> Select all unbatched requests on this page
                </label>
                <button type="submit" class="btn btn--primary" id="sendBatchBtn">
                    <i class="fas fa-paper-plane"></i> Send Batch Email &amp; Mark Done (<span id="selectedBatchCount">0</span>)
                </button>
            </div>
        </div>

        {{-- ─── REQUESTS TABLE ─── --}}
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">Pick</th>
                        <th>Reference</th>
                        <th>Requester</th>
                        <th>Requested Location</th>
                        <th>Books Requested</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        @php
                            $isBatched = $req->isBatched();
                            $eligible = $req->isEligibleForCollectionBatch();
                        @endphp
                        <tr class="orders-collections__row {{ $isBatched ? 'is-batched' : '' }}">
                            <td>
                                <input type="checkbox"
                                       name="order_ids[]"
                                       value="{{ $req->id }}"
                                       aria-label="Select collection request {{ $req->order_number }}"
                                       @disabled(!$eligible)
                                       title="{{ $eligible ? 'Select for notification' : 'This request is not eligible for notification' }}"
                                       class="batch-order-checkbox {{ $eligible ? 'is-pending-box' : 'is-batched-box' }}">
                            </td>
                            <td>
                                <code style="font-weight: 600;">{{ $req->order_number }}</code>
                                @if($req->collectionBatch)
                                    <span class="orders-collections__batch-tag">{{ $req->collectionBatch->batch_code }}</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $req->buyer_name }}</strong>
                                <span style="display:block; font-size:0.78rem; color:var(--muted);">{{ $req->buyer_email }}</span>
                                @if($req->buyer_phone)
                                    <span style="display:block; font-size:0.75rem; color:var(--muted);">{{ $req->buyer_phone }}</span>
                                @endif
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt" style="color: var(--gold);"></i>
                                {{ $req->collection_location ?: 'Not specified' }}
                            </td>
                            <td>
                                @foreach($req->items as $item)
                                    @if($item->edition === 'hardcopy')
                                        <div style="font-size: 0.82rem;">
                                            <strong>{{ $item->title }}</strong> &times; {{ $item->quantity }}
                                        </div>
                                    @endif
                                @endforeach
                            </td>
                            <td>
                                @if($req->fulfillment_status === 'collected')
                                    <span class="badge badge-completed">Collected</span>
                                @elseif($isBatched)
                                    <span class="badge badge-contacted">Batch Sent</span>
                                @else
                                    <span class="badge badge-pending">Awaiting Batch</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-size: 0.78rem; color: var(--muted);">
                                    {{ $req->created_at->format('M d, Y') }}
                                </span>
                            </td>
                            <td>
                                <div class="orders-index__actions-cell">
                                    <a href="{{ route('admin.orders.show', $req) }}" class="btn btn--secondary btn--sm" title="View Order">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 48px; color: var(--muted);">
                                No free hard-copy requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    @if($requests->hasPages())
        <div class="pagination-container">
            {{ $requests->links() }}
        </div>
    @endif

    {{-- ─── RECENT BATCHES ─── --}}
    @if($batches->isNotEmpty())
        <div class="orders-collections__history">
            <h3><i class="fas fa-history"></i> Recent Collection Batches</h3>
            <div class="orders-collections__history-grid">
                @foreach($batches as $batch)
                    <div class="orders-collections__history-card">
                        <strong>{{ $batch->batch_code }}</strong>
                        <span><i class="fas fa-map-marker-alt"></i> {{ $batch->location }}</span>
                        <span><i class="fas fa-clock"></i> {{ $batch->collection_date ? $batch->collection_date->format('M d, Y') . ' · ' : '' }}{{ $batch->collection_time }}</span>
                        <small>{{ $batch->recipients_count }} recipient(s) · Sent {{ optional($batch->sent_at)->diffForHumans() }}</small>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@endsection

@push('styles')
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/orders.css') }}">
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAllPending');
    const boxes = document.querySelectorAll('.batch-order-checkbox');
    const countEl = document.getElementById('selectedBatchCount');
    const toggleBlurBtn = document.getElementById('toggleBlurBtn');
    const table = document.querySelector('.orders-collections table');

    function updateCount() {
        const checked = document.querySelectorAll('.batch-order-checkbox:checked').length;
        if (countEl) countEl.textContent = checked;
    }

    boxes.forEach(function(box) {
        box.addEventListener('change', updateCount);
    });

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.batch-order-checkbox.is-pending-box').forEach(function(box) {
                box.checked = selectAll.checked;
            });
            updateCount();
        });
    }

    if (toggleBlurBtn && table) {
        toggleBlurBtn.addEventListener('click', function() {
            table.classList.toggle('is-unblurred');
        });
    }
});
</script>
@endpush
