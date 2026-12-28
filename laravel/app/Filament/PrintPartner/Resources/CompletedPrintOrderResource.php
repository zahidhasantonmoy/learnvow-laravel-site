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
            ->emptyStateHeading(fn (): string => __('print_partner.empty.history_heading'))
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
                    ->formatStateUsing(function (?string $state): string {
                        if ($state === null || $state === '') {
                            return '—';
                        }

                        $key = strtolower($state);
                        $translated = __('print_partner.payment_methods.'.$key);

                        return $translated === 'print_partner.payment_methods.'.$key ? strtoupper($state) : $translated;
                    }),
                TextColumn::make('courier')
                    ->label(__('print_partner.cols.courier'))
                    ->description(fn (PrintOrder $record): ?string => $record->tracking_number)
                    ->placeholder('—'),
                TextColumn::make('tracking_number')
                    ->label(__('print_partner.cols.tracking_number'))
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('delivered_at')
                    ->label(__('print_partner.cols.delivered'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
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
            'index' => ListCompletedPrintOrders::route('/'),
        ];
    }
}
