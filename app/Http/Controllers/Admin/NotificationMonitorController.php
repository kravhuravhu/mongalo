<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationMonitorController extends Controller
{
    public function index(Request $request)
    {
        $admin = Admin::findOrFail(session('admin_id'));
        abort_unless($admin->is_active && in_array($admin->role, ['admin', 'super_admin'], true), 403);

        $status = $request->input('status', 'all');
        if (!in_array($status, ['all', 'accepted', 'failed'], true)) {
            $status = 'all';
        }
        $installed = true;
        $attempts = null;
        $totals = ['accepted' => 0, 'failed' => 0];

        try {
            // Query the application table directly. Restricted MySQL hosts may
            // forbid information_schema queries even when this table is readable.
            $lastWeek = now()->subDays(7);
            $totals = [
                'accepted' => DB::table('notification_attempts')->where('status', 'accepted')
                    ->where('created_at', '>=', $lastWeek)->count(),
                'failed' => DB::table('notification_attempts')->where('status', 'failed')
                    ->where('created_at', '>=', $lastWeek)->count(),
            ];
            $attempts = DB::table('notification_attempts')
                ->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->orderByDesc('id')->paginate(25)->withQueryString();
        } catch (\Throwable) {
            $installed = false;
            $attempts = null;
        }

        return view('admin.operations.notifications', compact('installed', 'status', 'totals', 'attempts'));
    }
}
