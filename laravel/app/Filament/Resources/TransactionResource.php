<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Models\User;
use App\Models\WalletTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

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
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (WalletTransaction $record): string => (string) ($record->user?->email ?? $record->user?->phone ?? ''))
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'topup'), str_contains($state, 'credit'), str_contains($state, 'refund') => 'success',
                        str_contains($state, 'purchase'), str_contains($state, 'debit'), str_contains($state, 'renewal') => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('amount_poisha')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => ($state >= 0 ? '+৳' : '-৳').number_format(abs($state) / 100, 2)),
                TextColumn::make('balance_after_poisha')
                    ->label('Balance After')
                    ->formatStateUsing(fn (int $state): string => '৳'.number_format($state / 100, 2)),
                TextColumn::make('reference')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('description')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(fn (): array => WalletTransaction::query()
                        ->select('type')
                        ->distinct()
                        ->orderBy('type')
                        ->pluck('type', 'type')
                        ->all()),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
        ];
    }
}
