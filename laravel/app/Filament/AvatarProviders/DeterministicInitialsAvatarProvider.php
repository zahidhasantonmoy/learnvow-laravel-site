<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Generates a deterministic inline SVG data-URI avatar from the saved user name
 * so avatar initials never drift or depend on external avatar services (PARTNER-006).
 */
class DeterministicInitialsAvatarProvider implements AvatarProvider
{
    public function get(Model | Authenticatable $record): string
    {
        $name = trim((string) ($record->name ?? $record->email ?? 'U'));
        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) >= 2) {
            $initials = mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1));
        } else {
            $initials = mb_strtoupper(mb_substr($name, 0, 2));
        }

        $safeInitials = htmlspecialchars($initials ?: 'U', ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="32" fill="#14304A"/>'
            .'<text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" fill="#FDF8EE" '
            .'font-family="sans-serif" font-size="24" font-weight="700">'.$safeInitials.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
