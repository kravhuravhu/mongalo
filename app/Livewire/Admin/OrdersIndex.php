<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Services\AdminRealtimeSession;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only live order index. Existing controllers own all payment and fulfillment writes. */
class OrdersIndex extends Component
{
    use WithPagination;

    private const FILTERS = [
        'all', 'pending', 'paid', 'failed', 'refunded', 'free',
        'hardcopy', 'awaiting_shipment', 'overdue_shipment', 'free_request', 'awaiting_collection',
    ];

    public string $search = '';
    public string $filter = 'all';

    public function boot(): void
    {
        // Livewire updates do not use an admin.* route name. Check the real
        // admin session, MFA, active role and password fingerprint on every request.
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.orders.index');
    }

    public function mount(): void
    {
        $incomingSearch = request()->query('search', '');
        $this->search = is_string($incomingSearch)
            ? mb_substr(trim($incomingSearch), 0, 100) : '';

        foreach (['status', 'delivery', 'fulfillment', 'type'] as $name) {
            $incoming = request()->query($name, '');
            $candidate = is_string($incoming) ? $incoming : '';
            $candidate = $name === 'delivery' ? ($candidate === 'hardcopy' ? 'hardcopy' : '') : $candidate;
            $candidate = $name === 'type' ? ($candidate === 'free_request' ? 'free_request' : '') : $candidate;
            if (in_array($candidate, self::FILTERS, true)) {
                $this->filter = $candidate;
                break;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr(trim($this->search), 0, 100);
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, self::FILTERS, true) ? $filter : 'all';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filter = 'all';
        $this->resetPage();
    }

    public function render(): View
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.orders.index');

        // Validate hydrated public values again, even if a client bypasses controls.
        $filter = in_array($this->filter, self::FILTERS, true) ? $this->filter : 'all';
        $search = mb_substr(trim($this->search), 0, 100);
        $query = Order::query()->with(['book', 'items', 'collectionBatch']);

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $pattern = '%' . $search . '%';
                $builder->where('order_number', 'like', $pattern)
                    ->orWhere('buyer_name', 'like', $pattern)
                    ->orWhere('buyer_email', 'like', $pattern)
                    ->orWhere('collection_location', 'like', $pattern)
                    ->orWhereHas('book', fn ($book) => $book->where('title', 'like', $pattern))
                    ->orWhereHas('items', fn ($items) => $items->where('title', 'like', $pattern));
            });
        }

        if (in_array($filter, ['pending', 'paid', 'failed', 'refunded', 'free'], true)) {
            $query->where('payment_status', $filter);
        } elseif ($filter === 'hardcopy') {
            $query->where('delivery_type', 'hardcopy');
        } elseif ($filter === 'awaiting_shipment' || $filter === 'awaiting_collection') {
            $query->where('fulfillment_status', $filter);
        } elseif ($filter === 'overdue_shipment') {
            // Must match the dashboard's 48-hour overdue shipments card.
            $query->where('payment_status', 'paid')->where('delivery_type', 'hardcopy')
                ->whereIn('fulfillment_status', ['awaiting_shipment', 'awaiting_address'])
                ->where('created_at', '<=', now()->subHours(48));
        } elseif ($filter === 'free_request') {
            $query->whereIn('order_type', ['free_request', 'mixed']);
        }

        $orders = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20);
        $stats = [
            'total' => Order::count(),
            'revenue' => Order::where('payment_status', 'paid')->sum('amount'),
            'pending' => Order::where('payment_status', 'pending')->count(),
            'paid' => Order::where('payment_status', 'paid')->count(),
            'failed' => Order::where('payment_status', 'failed')->count(),
            'refunded' => Order::where('payment_status', 'refunded')->count(),
            'awaiting_shipment' => Order::whereIn('fulfillment_status', ['awaiting_shipment', 'awaiting_address'])->count(),
            'awaiting_collection' => Order::where('fulfillment_status', 'awaiting_collection')->count(),
        ];

        $filters = [
            'all' => 'All', 'pending' => 'Pending', 'paid' => 'Paid',
            'failed' => 'Failed', 'refunded' => 'Refunded', 'free' => 'Free',
            'hardcopy' => 'Hard copy', 'awaiting_shipment' => 'Awaiting shipment',
            'overdue_shipment' => 'Overdue 48h+', 'free_request' => 'Free requests',
            'awaiting_collection' => 'Awaiting collection',
        ];

        return view('livewire.admin.orders-index', compact('orders', 'stats', 'filters', 'filter'));
    }
}
