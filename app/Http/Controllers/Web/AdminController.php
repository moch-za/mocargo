<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function users(): View
    {
        $users = User::withCount('shipments')->orderBy('name')->get();

        return view('admin.users', compact('users'));
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $oldRole = $user->role;
        $user->role = $validated['role'];
        $user->save();

        $this->auditService->log(
            $request->user(),
            'USER_ROLE_UPDATED',
            'User',
            $user->id,
            ['role' => $oldRole],
            ['role' => $user->role]
        );

        return back()->with('success', "Role for {$user->name} updated to {$user->role}.");
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::with('user')->latest('created_at')->paginate(20);

        return view('admin.audit_logs', compact('logs'));
    }

    public function settings(): View
    {
        $settings = SystemSetting::orderBy('key')->get();

        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_low_max_hours' => ['required', 'numeric', 'min:1', 'max:72'],
            'delay_medium_max_hours' => ['required', 'numeric', 'gt:delay_low_max_hours', 'max:240'],
            'delay_alert_threshold_hours' => ['required', 'numeric', 'min:1', 'max:120'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $this->auditService->log($request->user(), 'CONFIG_UPDATED', 'SystemSetting', null, null, $validated);

        return back()->with('success', 'Delay threshold settings updated.');
    }
}
