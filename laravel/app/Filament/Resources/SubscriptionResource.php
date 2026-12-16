<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use App\Models\Subscription;
use App\Models\User;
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
                    ->label('Subscriber')
                    ->description(fn (Subscription $record): string => (string) ($record->user?->email ?? $record->user?->phone ?? ''))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('plan.name')
                    ->label('Plan')
                    ->placeholder('LearnVow Premium'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'trial' => 'info',
                        'grace' => 'warning',
                        'cancelled', 'expired' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('auto_renew_from_wallet')
                    ->label('Auto-Renew')
                    ->boolean(),
                TextColumn::make('starts_at')
                    ->label('Started')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Ends At')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('grace_ends_at')
                    ->label('Grace Until')
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'trial' => 'Trial',
                        'active' => 'Active',
                        'grace' => 'Grace Period',
                        'cancelled' => 'Cancelled',
                        'expired' => 'Expired',
                    ]),
            ]);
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
