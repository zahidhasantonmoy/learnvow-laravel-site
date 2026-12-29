<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use App\Models\User;
use App\Services\BillingService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.orders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.order_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.order_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('admin.orders.order_number'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('admin.orders.type'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.orders.types.'.$state);

                        return $t === 'admin.orders.types.'.$state ? ucfirst($state) : $t;
                    }),
                TextColumn::make('user.name')
                    ->label(__('admin.orders.customer'))
                    ->searchable(),
                TextColumn::make('total_poisha')
                    ->label(__('admin.orders.total'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state)),
                TextColumn::make('coupon.code')
                    ->label(__('admin.orders.coupon'))
                    ->formatStateUsing(fn (?string $state, Order $record): string => $state !== null
                        ? $state.' (-'.BnNumeral::formatMoney((int) $record->discount_poisha).')'
                        : '—')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('fee_poisha')
                    ->label(__('admin.orders.fee'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('giftCode.code')
                    ->label(__('admin.orders.gift_code'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('admin.orders.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.orders.statuses.'.$state);

                        return $t === 'admin.orders.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'cod_confirmed' => 'info',
                        'payment_submitted', 'pending' => 'warning',
                        'refunded', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('paid_at')
                    ->label(__('admin.orders.paid_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.orders.status'))
                    ->options(fn (): array => [
                        'pending' => __('admin.orders.statuses.pending'),
                        'payment_submitted' => __('admin.orders.statuses.payment_submitted'),
                        'cod_confirmed' => __('admin.orders.statuses.cod_confirmed'),
                        'paid' => __('admin.orders.statuses.paid'),
                        'refunded' => __('admin.orders.statuses.refunded'),
                        'cancelled' => __('admin.orders.statuses.cancelled'),
                    ]),
                SelectFilter::make('type')
                    ->label(__('admin.orders.type'))
                    ->options(fn (): array => [
                        'book' => __('admin.orders.types.book'),
                        'gift' => __('admin.orders.types.gift'),
                        'wallet_topup' => __('admin.orders.types.wallet_topup'),
                        'subscription' => __('admin.orders.types.subscription'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('invoice')
                        ->label(__('admin.orders.invoice_pdf'))
                        ->url(fn (Order $record): string => route('orders.invoice', $record))
                        ->openUrlInNewTab(),
                    Action::make('refund')
                        ->label(__('admin.orders.refund'))
                        ->color('danger')
                        ->visible(fn (Order $record): bool => $record->status === 'paid')
                        ->authorize(fn (Order $record): bool => auth()->user()?->can('refund', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.orders.refund_reason'))
                                ->helperText(__('admin.orders.refund_help'))
                                ->required()
                                ->maxLength(1000),
                            Checkbox::make('allow_negative_balance')
                                ->label(__('admin.orders.allow_negative_balance'))
                                ->helperText(__('admin.orders.allow_negative_balance_help'))
                                ->visible(fn (Order $record): bool => $record->type === 'wallet_topup' && (auth()->user()?->isSuperAdmin() ?? false))
                                ->default(false),
                        ])
                        ->action(function (Order $record, array $data): void {
                            app(BillingService::class)->refundOrder(
                                order: $record,
                                admin: auth()->user(),
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                                allowNegativeBalance: (bool) ($data['allow_negative_balance'] ?? false),
                            );
                        }),
                ])->tooltip(__('admin.common.actions')),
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
            'index' => ListOrders::route('/'),
        ];
    }
}
