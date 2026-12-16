<?php

namespace App\Filament\PrintPartner\Resources;

use App\Filament\PrintPartner\Resources\CompletedPrintOrderResource\Pages\ListCompletedPrintOrders;
use App\Models\PrintOrder;
use App\Models\User;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Completed Print Orders & Settlement History strictly scoped to the signed-in Print Partner.
 */
class CompletedPrintOrderResource extends Resource
{
    protected static ?string $model = PrintOrder::class;

    protected static ?string $slug = 'history';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    public static function getNavigationLabel(): string
    {
        return __('print_partner.history_nav');
    }

    public static function getModelLabel(): string
    {
        return __('print_partner.history_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('print_partner.history_plural');
    }

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('print-partner');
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('type', 'bd_pod')
            ->where('assigned_partner_id', auth()->id() ?? 0)
            ->where('status', 'delivered');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('delivered_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label(__('print_partner.cols.order_number'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label(__('print_partner.cols.book'))
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label(__('print_partner.cols.qty'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state)),
                TextColumn::make('partner_cost_poisha')
                    ->label(__('print_partner.cols.settlement'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state)),
                TextColumn::make('payment_method')
                    ->label(__('print_partner.cols.payment'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state)),
                TextColumn::make('courier')
                    ->label(__('print_partner.cols.courier'))
                    ->placeholder('—'),
                TextColumn::make('tracking_number')
                    ->label(__('print_partner.cols.tracking_number'))
                    ->fontFamily('mono')
                    ->placeholder('—'),
                TextColumn::make('delivered_at')
                    ->label(__('print_partner.cols.delivered'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('courier')
                    ->label(__('print_partner.cols.courier'))
                    ->options(fn (): array => PrintOrder::query()
                        ->where('type', 'bd_pod')
                        ->where('assigned_partner_id', auth()->id() ?? 0)
                        ->where('status', 'delivered')
                        ->whereNotNull('courier')
                        ->distinct()
                        ->orderBy('courier')
                        ->pluck('courier', 'courier')
                        ->all()),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCompletedPrintOrders::route('/'),
        ];
    }
}
