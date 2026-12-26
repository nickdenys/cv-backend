<?php

namespace App\Filament\Pages;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Components\Component;

class AccountSettings extends EditProfile
{
    protected static ?string $title = 'Account settings';

    protected function getEmailFormComponent(): Component
    {
        // User::canAccessPanel() only allows one email address, so changing it here would lock the user out.
        return parent::getEmailFormComponent()
            ->disabled()
            ->helperText('Admin access is tied to this address, so it cannot be changed here.');
    }
}
