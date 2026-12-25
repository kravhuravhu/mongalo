<div class="orders-index orders-collections live-ops" wire:poll.25s.visible>
    <header class="orders-index__header">
        <div>
            <h2 class="live-ops__heading">Free collection requests</h2>
            <p class="live-ops__help">Filters and counts refresh every 25 seconds while visible. Selected requests stay selected until you change filters.</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="btn btn--secondary btn--sm">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> All Orders
        </a>
    </header>

    <div class="live-ops__filters" role="group" aria-label="Collection filters">
        <label class="live-ops__field">Search requests
            <input type="search" wire:model.live.debounce.500ms="search" maxlength="100"
                placeholder="Reference, name, email or book" autocomplete="off">
        </label>
        <label class="live-ops__field">Requested location
            <select wire:model.change.live="location">
                <option value="">All locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc }}">{{ $loc }}</option>
                @endforeach
            </select>
        </label>
        <button type="button" class="btn btn--secondary btn--sm" wire:click="clearFilters">
            <i class="fas fa-times" aria-hidden="true"></i> Reset filters
        </button>
    </div>
    <div class="orders-index__filters" role="group" aria-label="Collection status">
        <button type="button" wire:click="setState('all')"
            class="orders-index__filter {{ $state === 'all' ? 'orders-index__filter--active' : '' }}"
            aria-pressed="{{ $state === 'all' ? 'true' : 'false' }}">All</button>
        <button type="button" wire:click="setState('pending')"
            class="orders-index__filter {{ $state === 'pending' ? 'orders-index__filter--active' : '' }}"
            aria-pressed="{{ $state === 'pending' ? 'true' : 'false' }}">Awaiting notification ({{ $pendingCount }})</button>
        <button type="button" wire:click="setState('sent')"
            class="orders-index__filter {{ $state === 'sent' ? 'orders-index__filter--active' : '' }}"
            aria-pressed="{{ $state === 'sent' ? 'true' : 'false' }}">Notified ({{ $batchedCount }})</button>
    </div>

    <div class="live-ops__feedback" wire:loading.delay
         wire:target="search,location,setState,clearFilters,selectVisible,selectedIds,nextPage,previousPage,gotoPage"
         role="status" aria-live="polite">Updating collection requests...</div>

    {{-- Native POST remains responsible for all validation, row locking and branded emails. --}}
    <form method="POST" action="{{ route('admin.orders.collections.send-batch') }}" id="batchCollectionForm">
        @csrf
        <div class="orders-collections__composer" wire:ignore>
            <div class="orders-collections__composer-head">
                <h3><i class="fas fa-bullhorn" aria-hidden="true"></i> Send Collection Batch Notification</h3>
                <span>Only eligible free hardcopy requests may be sent together.</span>
            </div>
            <div class="orders-collections__composer-grid">
                <div class="form-group">
                    <label for="batch_location">Collection Location *</label>
                    <input type="text" name="location" id="batch_location" maxlength="255" required
                        value="{{ old('location') }}" placeholder="Collection venue">
                </div>
                <div class="form-group">
                    <label for="batch_date">Collection Date</label>
                    <input type="date" name="collection_date" id="batch_date" value="{{ old('collection_date') }}">
                </div>
                <div class="form-group">
                    <label for="batch_time">Collection Time *</label>
                    <input type="text" name="collection_time" id="batch_time" maxlength="120" required
                        value="{{ old('collection_time') }}" placeholder="11:00 AM - 1:00 PM">
                </div>
            </div>
            <div class="form-group" style="margin-top:12px">
                <label for="batch_instructions">Collection instructions</label>
                <textarea name="instructions" id="batch_instructions" maxlength="1000" rows="2">{{ old('instructions') }}</textarea>
            </div>
        </div>

        <div class="live-ops__toolbar">
            <span aria-live="polite">{{ $requests->total() }} matching requests</span>
            <button type="button" class="btn btn--secondary btn--sm" wire:click="selectVisible">
                <i class="fas fa-check-square" aria-hidden="true"></i> Toggle eligible requests on this page
            </button>
            <span>{{ count($selectedIds) }} selected</span>
        </div>
        <div class="table-wrap" role="region" aria-label="Collection requests table" tabindex="0">
            <table>
                <thead>
                    <tr><th>Pick</th><th>Reference</th><th>Requester</th><th>Requested location</th>
                        <th>Books</th><th>Status</th><th>Requested</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        @php($eligible = $req->isEligibleForCollectionBatch())
                        <tr wire:key="collection-{{ $req->id }}" class="orders-collections__row {{ $req->isBatched() ? 'is-batched' : '' }}">
                            <td>
                                <input type="checkbox" name="order_ids[]" value="{{ $req->id }}"
                                    wire:model.live="selectedIds" @disabled(!$eligible)
                                    aria-label="Select {{ $req->order_number }}"
                                    title="{{ $eligible ? 'Select for notification' : 'Request is not eligible for a new batch' }}">
                            </td>
                            <td><code>{{ $req->order_number }}</code>
                                @if($req->collectionBatch)
                                    <small class="orders-collections__batch-tag">{{ $req->collectionBatch->batch_code }}</small>
                                @endif
                            </td>
                            <td><strong>{{ $req->buyer_name }}</strong><br><small>{{ $req->buyer_email }}</small></td>
                            <td>{{ $req->collection_location ?: 'Not specified' }}</td>
                            <td>
                                @forelse($req->items->filter(fn ($item) => $item->edition === 'hardcopy' && $item->is_free) as $item)
                                    <div>{{ $item->title }} x {{ $item->quantity }}</div>
                                @empty
                                    <span>{{ $req->order_type === 'free_request' ? ($req->book->title ?? 'Hardcopy request') : 'No free hardcopies' }}</span>
                                @endforelse
                            </td>
                            <td>
                                @if(!in_array($req->payment_status, ['paid', 'free'], true))
                                    <span class="badge badge-pending">Payment unresolved ({{ ucfirst($req->payment_status) }})</span>
                                @elseif($req->fulfillment_status === 'collected')
                                    <span class="badge badge-completed">Collected</span>
                                @elseif($req->isBatched())
                                    <span class="badge badge-contacted">Batch sent</span>
                                @elseif($eligible)
                                    <span class="badge badge-pending">Awaiting batch</span>
                                @else
                                    <span class="badge badge-pending">Not eligible for collection</span>
                                @endif
                            </td>
                            <td>{{ $req->created_at?->format('d M Y') }}</td>
                            <td><a href="{{ route('admin.orders.show', $req) }}" class="btn btn--secondary btn--sm">Manage order</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="live-ops__empty">No collection requests match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="live-ops__toolbar">
            <button type="submit" class="btn btn--primary" @disabled(count($selectedIds) === 0)>
                <i class="fas fa-paper-plane" aria-hidden="true"></i> Send batch email ({{ count($selectedIds) }})
            </button>
            <span class="live-ops__help">The server rechecks eligibility under a database lock before dispatch.</span>
        </div>
    </form>

    <div class="pagination-container">{{ $requests->links() }}</div>

    @if($batches->isNotEmpty())
        <div class="orders-collections__history">
            <h3><i class="fas fa-history" aria-hidden="true"></i> Recent Collection Batches</h3>
            <div class="orders-collections__history-grid">
                @foreach($batches as $batch)
                    <div class="orders-collections__history-card" wire:key="batch-{{ $batch->id }}">
                        <strong>{{ $batch->batch_code }}</strong>
                        <span>{{ $batch->location }}</span>
                        <span>{{ $batch->collection_date?->format('d M Y') }} {{ $batch->collection_time }}</span>
                        <small>{{ $batch->recipients_count }} accepted by mail transport</small>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
