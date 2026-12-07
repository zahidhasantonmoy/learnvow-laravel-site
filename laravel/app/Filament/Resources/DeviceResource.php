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

    protected static string | UnitEnum | null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('User')->searchable()->sortable(),
                TextColumn::make('user.phone')->label('Phone')->searchable(),
                TextColumn::make('device_name')->label('Device')->searchable(),
                TextColumn::make('device_id')->label('Fingerprint')->limit(24),
                TextColumn::make('platform')->badge(),
                TextColumn::make('last_seen_at')->dateTime()->sortable(),
                TextColumn::make('revoked_at')
                    ->label('State')
                    ->getStateUsing(fn (Device $record): string => $record->revoked_at === null ? 'Active' : 'Revoked')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Active' ? 'success' : 'danger'),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->visible(fn (Device $record): bool => $record->revoked_at === null)
                    ->authorize(fn (Device $record): bool => auth()->user()?->can('revoke', $record) ?? false)
                    ->requiresConfirmation()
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
