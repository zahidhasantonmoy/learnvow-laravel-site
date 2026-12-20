<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceResource\Pages\ListDevices;
use App\Models\Device;
use App\Models\User;
use App\Services\DeviceService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.devices');
    }

    public static function getModelLabel(): string
    {
        return __('admin.devices.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.devices.plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('admin.devices.user'))
                    ->description(fn (Device $record): ?string => $record->user?->phone ? BnNumeral::convert($record->user->phone) : null)
                    ->searchable(['user.name', 'user.phone'])
                    ->sortable(),
                TextColumn::make('user.phone')
                    ->label(__('admin.users.phone'))
                    ->searchable()
                    ->formatStateUsing(fn (?string $state): ?string => $state !== null ? BnNumeral::convert($state) : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('device_name')->label(__('admin.devices.device_name'))->searchable(),
                TextColumn::make('device_id')
                    ->label(__('admin.devices.device_id'))
                    ->fontFamily('mono')
                    ->limit(16)
                    ->tooltip(fn (Device $record): string => (string) $record->device_id),
                TextColumn::make('platform')
                    ->label(__('admin.devices.platform'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $key = strtolower($state);
                        $translated = __("admin.devices.platforms.{$key}");

                        return $translated === "admin.devices.platforms.{$key}" ? ucfirst($state) : $translated;
                    }),
                TextColumn::make('last_seen_at')
                    ->label(__('admin.devices.last_seen'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable(),
                TextColumn::make('revoked_at')
                    ->label(__('admin.common.status'))
                    ->getStateUsing(fn (Device $record): string => $record->revoked_at === null ? __('admin.common.active') : __('admin.common.revoked'))
                    ->badge()
                    ->color(fn (Device $record): string => $record->revoked_at === null ? 'success' : 'danger'),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label(__('admin.devices.force_revoke'))
                    ->color('danger')
                    ->visible(fn (Device $record): bool => $record->revoked_at === null)
                    ->authorize(fn (Device $record): bool => auth()->user()?->can('revoke', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.devices.confirm_revoke'))
                    ->action(function (Device $record): void {
                        app(DeviceService::class)->revoke(
                            device: $record,
                            actor: auth()->user(),
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
            ]);
    }

    private static function formatDateTime($date): string
    {
        $monthsBn = [
            1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
            5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
            9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
        ];

        if (app()->getLocale() === 'bn') {
            return BnNumeral::convert($date->format('d')).' '.$monthsBn[(int) $date->format('n')].' '.BnNumeral::convert($date->format('Y, H:i'));
        }

        return $date->format('d M Y, H:i');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
        ];
    }
}
