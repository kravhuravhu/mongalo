<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminSecurityMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAccountController extends Controller
{
    private function superAdmin(Request $request): Admin
    {
        $actor = Admin::findOrFail($request->session()->get('admin_id'));
        abort_unless($actor->isSuperAdmin(), 403);
        return $actor;
    }

    private function confirmPassword(Request $request, Admin $actor): void
    {
        $request->validate(['current_password' => ['required', 'string']]);
        if (!Hash::check($request->input('current_password'), $actor->password)) {
            throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
        }
    }

    public function index(Request $request)
    {
        $actor = $this->superAdmin($request);
        $admins = Admin::query()->orderBy('id')->get();
        return view('admin.admins.index', compact('actor', 'admins'));
    }

    public function store(Request $request, AdminSecurityMailer $mailer)
    {
        $actor = $this->superAdmin($request);
        $this->confirmPassword($request, $actor);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')],
            'role' => ['required', Rule::in(array_keys(Admin::ROLE_LABELS))],
        ]);
        if (!$mailer->available()) {
            return back()->withInput($request->only('name', 'email', 'role'))
                ->with('error', 'Configure a real mail transport before inviting an administrator.');
        }

        $newAdmin = DB::transaction(static function () use ($data) {
            $admin = new Admin();
            $admin->name = $data['name'];
            $admin->email = $data['email'];
            // No temporary password is shared or displayed.
            $admin->password = Hash::make(Str::random(64));
            $admin->role = $data['role'];
            $admin->is_active = true;
            $admin->save();
            return $admin;
        });

        try {
            $mailer->sendInvitation($newAdmin);
        } catch (\Throwable) {
            Log::warning('Admin invitation delivery failed', ['admin_id' => $newAdmin->id, 'actor_id' => $actor->id]);
            return redirect()->route('admin.admins.index')
                ->with('warning', 'Account created, but invitation delivery failed. Retry from the account list.');
        }

        Log::info('Admin account created', ['admin_id' => $newAdmin->id, 'actor_id' => $actor->id]);
        return redirect()->route('admin.admins.index')->with('success', 'Administrator created. An invitation email was sent.');
    }

    public function sendInvitation(Request $request, Admin $admin, AdminSecurityMailer $mailer)
    {
        $actor = $this->superAdmin($request);
        $this->confirmPassword($request, $actor);
        if (!$admin->is_active) {
            return back()->with('error', 'Activate this account before inviting the administrator.');
        }
        try {
            $mailer->sendInvitation($admin);
        } catch (\Throwable) {
            Log::warning('Admin invitation resend failed', ['admin_id' => $admin->id, 'actor_id' => $actor->id]);
            return back()->with('error', 'Invitation could not be sent. Check the email configuration.');
        }
        Log::info('Admin invitation resent', ['admin_id' => $admin->id, 'actor_id' => $actor->id]);
        return back()->with('success', 'A new invitation link was emailed. Previous links are invalid.');
    }

    public function updateRole(Request $request, Admin $admin)
    {
        $actor = $this->superAdmin($request);
        $this->confirmPassword($request, $actor);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(Admin::ROLE_LABELS))]]);
        if ($admin->is($actor)) {
            return back()->with('error', 'You cannot change your own role.');
        }
        DB::transaction(static function () use ($admin, $data) {
            // Lock all super-admin rows before changing privileges.
            $superAdmins = Admin::query()->where('role', 'super_admin')->lockForUpdate()->get();
            $target = Admin::query()->whereKey($admin->id)->lockForUpdate()->firstOrFail();
            if ($target->role === 'super_admin' && $target->is_active && $data['role'] !== 'super_admin'
                && $superAdmins->where('is_active', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'The last active super admin cannot be demoted.']);
            }
            $target->role = $data['role'];
            $target->save();
        });
        Log::warning('Admin role changed', ['admin_id' => $admin->id, 'actor_id' => $actor->id, 'role' => $data['role']]);
        return back()->with('success', 'Administrator role updated.');
    }

    public function updateStatus(Request $request, Admin $admin)
    {
        $actor = $this->superAdmin($request);
        $this->confirmPassword($request, $actor);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        if ($admin->is($actor)) {
            return back()->with('error', 'You cannot disable your own account.');
        }
        $active = (bool) $data['is_active'];
        DB::transaction(static function () use ($admin, $active) {
            $superAdmins = Admin::query()->where('role', 'super_admin')->lockForUpdate()->get();
            $target = Admin::query()->whereKey($admin->id)->lockForUpdate()->firstOrFail();
            if (!$active && $target->is_active && $target->role === 'super_admin'
                && $superAdmins->where('is_active', true)->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'The last active super admin cannot be disabled.']);
            }
            $target->is_active = $active;
            $target->save();
        });
        Log::warning('Admin account status changed', ['admin_id' => $admin->id, 'actor_id' => $actor->id, 'active' => $active]);
        return back()->with('success', $active ? 'Administrator activated.' : 'Administrator disabled. Existing sessions will be revoked on the next request.');
    }

    public function resetMfa(Request $request, Admin $admin, AdminSecurityMailer $mailer)
    {
        $actor = $this->superAdmin($request);
        $this->confirmPassword($request, $actor);
        if ($admin->is($actor)) {
            return back()->with('error', 'Reset your own MFA from Account Security.');
        }
        try {
            // Notify the account owner before resetting their verification methods.
            $mailer->sendMfaResetNotice($admin);
        } catch (\Throwable) {
            Log::warning('Admin MFA reset notification failed', ['admin_id' => $admin->id, 'actor_id' => $actor->id]);
            return back()->with('error', 'MFA was not reset because the security notification could not be delivered.');
        }
        $admin->two_factor_secret = null;
        $admin->two_factor_recovery_codes = null;
        $admin->two_factor_confirmed_at = null;
        $admin->save();
        Log::warning('Admin MFA reset by super admin', ['admin_id' => $admin->id, 'actor_id' => $actor->id]);
        return back()->with('success', 'MFA reset. This administrator must enroll on the next sign-in.');
    }
}
