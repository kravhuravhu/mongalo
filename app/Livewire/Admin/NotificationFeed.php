<?php

namespace App\Livewire\Admin;

use App\Services\AdminRealtimeSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/** Read-only transport attempt feed; restricted to full admins on every update. */
class NotificationFeed extends Component
{
    use WithPagination;

    public string $status = 'all';

    public function boot(): void
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.notifications.index');
    }

    public function mount(): void
    {
        $incoming = request()->query('status', 'all');
        $this->status = in_array($incoming, ['all', 'accepted', 'failed'], true) ? $incoming : 'all';
    }

    public function updatedStatus(): void
    {
        if (!in_array($this->status, ['all', 'accepted', 'failed'], true)) {
            $this->status = 'all';
        }
        $this->resetPage();
    }

    public function render(): View
    {
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.notifications.index');

        $installed = true;
        $attempts = null;
        $totals = ['accepted' => 0, 'failed' => 0];
        $selectedStatus = in_array($this->status, ['all', 'accepted', 'failed'], true)
            ? $this->status : 'all';

        try {
            $lastWeek = now()->subDays(7);
            $totals = [
                'accepted' => DB::table('notification_attempts')->where('status', 'accepted')
                    ->where('created_at', '>=', $lastWeek)->count(),
                'failed' => DB::table('notification_attempts')->where('status', 'failed')
                    ->where('created_at', '>=', $lastWeek)->count(),
            ];
            $attempts = DB::table('notification_attempts')
                ->when($selectedStatus !== 'all', fn ($query) => $query->where('status', $selectedStatus))
                ->orderByDesc('id')->paginate(25);
        } catch (Throwable) {
            // A missing Patch 17 SQL table should show an installation notice.
            $installed = false;
        }

        return view('livewire.admin.notification-feed', compact('installed', 'totals', 'attempts'));
    }
}
