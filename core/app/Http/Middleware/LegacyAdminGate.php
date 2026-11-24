<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Guards the old template admin panel (/legacy-admin).
 *
 * That panel has no per-permission checks, its own unthrottled login and a
 * guessable password-reset code. Only an active super admin who already
 * signed in through the To-App admin console (/adto-app) may use it.
 */
class LegacyAdminGate
{
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::guard('admin')->user();

        if (!$admin) {
            return redirect()->route('toapp.admin.login');
        }

        $isActive = $admin->status === null || (int) $admin->status === 1;
        $isSuperAdmin = ($admin->role ?: Admin::ROLE_SUPER_ADMIN) === Admin::ROLE_SUPER_ADMIN;

        abort_unless($isActive && $isSuperAdmin, 403, 'The legacy admin panel is restricted to super admins.');

        return $next($request);
    }
}
