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
 * GET /print-partner/login, show a safe Switch Account confirmation view instead
 * of mutating auth state on a GET request (prevents accidental logout / Logout-CSRF).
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
                $roles = $user->getRoleNames()->all();
                $priority = ['super-admin', 'admin', 'support', 'author', 'reader'];
                $primaryRole = 'user';
                foreach ($priority as $candidate) {
                    if (in_array($candidate, $roles, true)) {
                        $primaryRole = $candidate;
                        break;
                    }
                }
                $roleKey = 'support.roles.'.$primaryRole;
                $roleLabel = trans()->has($roleKey)
                    ? __($roleKey)
                    : ucwords(str_replace('-', ' ', $primaryRole));

                return response()
                    ->view('filament.print-partner.switch-account', [
                        'user' => $user,
                        'roleLabel' => $roleLabel,
                    ], 403)
                    ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            }
        }

        return $next($request);
    }
}
