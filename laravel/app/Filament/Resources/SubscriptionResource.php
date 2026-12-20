<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use App\Models\Subscription;
use App\Models\User;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $slug = 'subscriptions';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.subscriptions');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.subscription_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.subscription_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('admin.subscriptions.subscriber'))
                    ->description(fn (Subscription $record): string => (string) ($record->user?->email ?? $record->user?->phone ?? ''))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('plan.name')
                    ->label(__('admin.subscriptions.plan'))
                    ->placeholder('LearnVow Premium'),
                TextColumn::make('status')
                    ->label(__('admin.subscriptions.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.subscriptions.statuses.'.$state);

                        return $t === 'admin.subscriptions.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'trial' => 'info',
                        'grace' => 'warning',
                        'cancelled', 'expired' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('auto_renew_from_wallet')
                    ->label(__('admin.subscriptions.auto_renew'))
                    ->boolean(),
                TextColumn::make('starts_at')
                    ->label(__('admin.subscriptions.started'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__('admin.subscriptions.ends_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('grace_ends_at')
                    ->label(__('admin.subscriptions.grace_until'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.subscriptions.status'))
                    ->options(fn (): array => [
                        'trial' => __('admin.subscriptions.statuses.trial'),
                        'active' => __('admin.subscriptions.statuses.active'),
                        'grace' => __('admin.subscriptions.statuses.grace'),
                        'cancelled' => __('admin.subscriptions.statuses.cancelled'),
                        'expired' => __('admin.subscriptions.statuses.expired'),
                    ]),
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
            'index' => ListSubscriptions::route('/'),
        ];
    }
}
