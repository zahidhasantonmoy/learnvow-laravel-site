<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TransactionResource extends Resource
{
    protected static ?string $model = WalletTransaction::class;

    protected static ?string $slug = 'transactions';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.transactions');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.transaction_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.transaction_plural');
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
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label(__('admin.transactions.id'))
                    ->formatStateUsing(fn (int|string $state): string => BnNumeral::convert((string) $state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label(__('admin.transactions.user'))
                    ->description(fn (WalletTransaction $record): string => (string) ($record->user?->email ?? $record->user?->phone ?? ''))
                    ->limit(22)
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('admin.transactions.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateType($state))
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'topup'), str_contains($state, 'credit'), str_contains($state, 'refund') => 'success',
                        str_contains($state, 'purchase'), str_contains($state, 'debit'), str_contains($state, 'renewal') => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('amount_poisha')
                    ->label(__('admin.transactions.amount'))
                    ->formatStateUsing(fn (int $state): string => ($state >= 0 ? '+' : '-').BnNumeral::formatMoney(abs($state))),
                TextColumn::make('balance_after_poisha')
                    ->label(__('admin.transactions.balance_after'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state)),
                TextColumn::make('reference')
                    ->label(__('admin.transactions.reference'))
                    ->limit(18)
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('description')
                    ->label(__('admin.transactions.description'))
                    ->description(fn (WalletTransaction $record): string => (string) ($record->reference ?? ''))
                    ->limit(36)
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('admin.transactions.created_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => self::formatDateTime($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.transactions.type'))
                    ->options(fn (): array => WalletTransaction::query()
                        ->select('type')
                        ->distinct()
                        ->orderBy('type')
                        ->pluck('type')
                        ->mapWithKeys(fn (string $type): array => [$type => self::translateType($type)])
                        ->all()),
            ]);
    }

    private static function translateType(string $state): string
    {
        $key = 'admin.transactions.types.'.$state;
        $translated = __($key);

        return $translated !== $key ? $translated : ucwords(str_replace('_', ' ', $state));
    }

    private static function formatDateTime(Carbon|string|null $state): string
    {
        if (! $state) {
            return '—';
        }

        $date = $state instanceof Carbon ? $state : Carbon::parse($state);
        if (app()->getLocale() === 'bn') {
            $months = [
                1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
                5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
                9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
            ];

            return BnNumeral::convert($date->format('d')).' '.$months[(int) $date->format('n')].' '.BnNumeral::convert($date->format('Y, H:i'));
        }

        return $date->format('d M Y, H:i');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
        ];
    }
}
