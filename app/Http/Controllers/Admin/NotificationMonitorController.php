<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;

class NotificationMonitorController extends Controller
{
    public function index(Request $request)
    {
        $admin = Admin::findOrFail(session('admin_id'));
        abort_unless($admin->is_active && in_array($admin->role, ['admin', 'super_admin'], true), 403);

        // The Livewire component queries and authorizes every refresh.
        return view('admin.operations.notifications');
    }
}
