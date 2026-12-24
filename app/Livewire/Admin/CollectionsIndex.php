<?php

namespace App\Livewire\Admin;

use App\Models\CollectionBatch;
use App\Models\Order;
use App\Services\AdminRealtimeSession;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

/** Live collection queue. Sending remains in the existing locked controller. */
class CollectionsIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $state = 'all';
    public string $location = '';
    public array $selectedIds = [];

    public function boot(): void
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.orders.collections');
    }

    public function mount(): void
    {
        $search = request()->query('search', '');
        $location = request()->query('location', '');
        $state = request()->query('state', 'all');
        $this->search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $this->location = is_string($location) ? mb_substr(trim($location), 0, 255) : '';
        $this->state = in_array($state, ['all', 'pending', 'sent'], true) ? $state : 'all';
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr(trim($this->search), 0, 100);
        $this->resetSelectionAndPage();
    }

    public function updatedLocation(): void
    {
        $this->location = mb_substr(trim($this->location), 0, 255);
        $this->resetSelectionAndPage();
    }

    public function updatedSelectedIds(): void
    {
        $this->selectedIds = $this->eligibleOnPage(
            $this->selectedIds, $this->queue()->paginate(30)->getCollection()
        );
    }

    /** Keep only eligible, currently visible IDs, including after a poll. */
    private function eligibleOnPage(array $requested, iterable $visible): array
    {
        $ids = [];
        foreach ($requested as $id) {
            if ((is_string($id) || is_int($id)) && ctype_digit((string) $id) && (int) $id > 0) {
                $ids[(string) $id] = true;
            }
        }
        $approved = [];
        foreach ($visible as $order) {
            if ($order->isEligibleForCollectionBatch() && isset($ids[(string) $order->id])) {
                $approved[] = (string) $order->id;
            }
        }
        return $approved;
    }

    public function setState(string $state): void
    {
        $this->state = in_array($state, ['all', 'pending', 'sent'], true) ? $state : 'all';
        $this->resetSelectionAndPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->location = '';
        $this->state = 'all';
        $this->resetSelectionAndPage();
    }

    public function updatedPaginators(): void
    {
        $this->selectedIds = [];
    }

    public function selectVisible(): void
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.orders.collections');
        $visible = $this->queue()->paginate(30)->getCollection()
            ->filter(static fn (Order $order) => $order->isEligibleForCollectionBatch())
            ->pluck('id')->map(static fn ($id) => (string) $id)->all();
        $this->selectedIds = $visible && !array_diff($visible, $this->selectedIds) ? [] : $visible;
    }

    private function resetSelectionAndPage(): void
    {
        $this->selectedIds = [];
        $this->resetPage();
    }

    private function queue(): Builder
    {
        $query = Order::query()->with(['items', 'book', 'collectionBatch'])
            ->where(function (Builder $builder) {
                $builder->whereIn('fulfillment_status', ['awaiting_collection', 'ready_for_collection', 'collected'])
                    ->orWhereNotNull('collection_batch_id')
                    ->orWhere(function (Builder $free) {
                        $free->where('order_type', 'free_request')->where('delivery_type', 'hardcopy');
                    });
            });

        $state = in_array($this->state, ['all', 'pending', 'sent'], true) ? $this->state : 'all';
        if ($state === 'pending') {
            $query->whereNull('batch_notified_at');
        } elseif ($state === 'sent') {
            $query->whereNotNull('batch_notified_at');
        }
        $location = mb_substr(trim($this->location), 0, 255);
        if ($location !== '') {
            $query->where('collection_location', $location);
        }
        $search = mb_substr(trim($this->search), 0, 100);
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $like = '%' . $search . '%';
                $builder->where('order_number', 'like', $like)
                    ->orWhere('buyer_name', 'like', $like)
                    ->orWhere('buyer_email', 'like', $like)
                    ->orWhere('collection_location', 'like', $like)
                    ->orWhereHas('items', fn ($items) => $items->where('title', 'like', $like));
            });
        }
        return $query->orderByRaw('batch_notified_at IS NOT NULL ASC')
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    public function render(): View
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.orders.collections');
        $requests = $this->queue()->paginate(30);
        $this->selectedIds = $this->eligibleOnPage($this->selectedIds, $requests->getCollection());
        $pendingCount = Order::where('order_type', 'free_request')
            ->where('delivery_type', 'hardcopy')
            ->whereIn('payment_status', ['paid', 'free'])
            ->where('fulfillment_status', 'awaiting_collection')
            ->whereNull('collection_batch_id')->whereNull('batch_notified_at')->count();
        $batchedCount = Order::whereNotNull('batch_notified_at')->count();
        $locations = Order::whereNotNull('collection_location')->where('collection_location', '!=', '')
            ->distinct()->orderBy('collection_location')->pluck('collection_location');
        $batches = CollectionBatch::orderByDesc('sent_at')->orderByDesc('id')->limit(10)->get();

        return view('livewire.admin.collections-index', compact(
            'requests', 'pendingCount', 'batchedCount', 'locations', 'batches'
        ));
    }
}
