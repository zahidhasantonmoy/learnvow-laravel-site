<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceResource\Pages\ListDevices;
use App\Models\Device;
use App\Models\User;
use App\Services\DeviceService;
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
                TextColumn::make('user.name')->label(__('admin.devices.user'))->searchable()->sortable(),
                TextColumn::make('user.phone')->label(__('admin.users.phone'))->searchable(),
                TextColumn::make('device_name')->label(__('admin.devices.device_name'))->searchable(),
                TextColumn::make('device_id')->label(__('admin.devices.device_id'))->fontFamily('mono')->limit(24),
                TextColumn::make('platform')->label(__('admin.devices.platform'))->badge(),
                TextColumn::make('last_seen_at')->label(__('admin.devices.last_seen'))->dateTime()->sortable(),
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
