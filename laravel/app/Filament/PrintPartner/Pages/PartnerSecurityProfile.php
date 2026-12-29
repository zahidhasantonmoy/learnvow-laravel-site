<?php

namespace App\Filament\PrintPartner\Pages;

use Filament\Auth\Pages\EditProfile;

/**
 * Distinct slug so Filament's TOTP 2FA profile page never collides with
 * the custom PartnerProfilePage at /print-partner/profile.
 */
class PartnerSecurityProfile extends EditProfile
{
    protected static ?string $slug = 'security-profile';
}
