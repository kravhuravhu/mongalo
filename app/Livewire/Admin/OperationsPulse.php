<?php

namespace App\Livewire\Admin;

use App\Services\AdminOperationsOverview;
use App\Services\AdminRealtimeSession;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** A read-only, role-filtered snapshot refreshed while the dashboard is visible. */
class OperationsPulse extends Component
{
    public function boot(): void
    {
        // Re-run the same session, MFA and password fingerprint checks on updates.
        app(AdminRealtimeSession::class)->requireAdminRoute('admin.dashboard');
    }

    public function render(): View
    {
        $admin = app(AdminRealtimeSession::class)->requireAdminRoute('admin.dashboard');
        $operationCards = app(AdminOperationsOverview::class)->cards($admin);

        return view('livewire.admin.operations-pulse', compact('operationCards'));
    }
}
