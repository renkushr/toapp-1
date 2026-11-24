<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvestorAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('investor')->check()) {
            return redirect()->route('investor.login');
        }

        $investor = Auth::guard('investor')->user();

        if (!$investor->status) {
            Auth::guard('investor')->logout();

            return redirect()->route('investor.login')->withErrors(['email' => 'This investor account is disabled.']);
        }

        return $next($request);
    }
}
