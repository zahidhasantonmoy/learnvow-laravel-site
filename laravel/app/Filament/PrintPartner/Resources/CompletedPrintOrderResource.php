<?php

namespace App\Filament\PrintPartner\Resources;

use App\Filament\PrintPartner\Resources\CompletedPrintOrderResource\Pages\ListCompletedPrintOrders;
use App\Models\PrintOrder;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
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

    protected static ?string $navigationLabel = 'Completed History';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Completed Print Order';

    protected static ?string $pluralModelLabel = 'Completed Print History';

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
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label('Book')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Qty'),
                TextColumn::make('partner_cost_poisha')
                    ->label('Partner Settlement')
                    ->formatStateUsing(fn (int $state): string => '৳'.number_format($state / 100, 2)),
                TextColumn::make('payment_method')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state)),
                TextColumn::make('courier')
                    ->placeholder('—'),
                TextColumn::make('tracking_number')
                    ->label('Tracking #')
                    ->placeholder('—'),
                TextColumn::make('delivered_at')
                    ->label('Delivered')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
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
