<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a signed-in user with a non-partner role (e.g. Author or Reader) visits
 * /print-partner/login, cleanly sign them out and redirect back to the login form
 * with a helpful notice instead of trapping them on a bare 403 page (PARTNER-002).
 */
class RedirectWrongRoleOnPartnerLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->is('print-partner/login')
            && $request->isMethod('GET')
            && Auth::guard('web')->check()
        ) {
            $user = Auth::guard('web')->user();

            if ($user instanceof User && ! $user->hasRole('print-partner')) {
                $roleLabel = ucfirst((string) ($user->getRoleNames()->first() ?? 'user'));

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                Notification::make()
                    ->title("Signed out from {$roleLabel} account")
                    ->body('Please sign in with your Print Partner credentials to access the Print Partner portal.')
                    ->warning()
                    ->send();

                return redirect('/print-partner/login')
                    ->with('status', "You were signed in as {$roleLabel} — sign in below to use the Print Partner panel.");
            }
        }

        return $next($request);
    }
}
