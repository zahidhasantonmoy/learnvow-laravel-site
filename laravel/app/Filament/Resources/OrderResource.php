<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use App\Models\User;
use App\Services\BillingService;
use BackedEnum;
use Filament\Actions\Action;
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
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge(),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->searchable(),
                TextColumn::make('total_poisha')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '৳'.number_format($state / 100, 2)),
                TextColumn::make('coupon.code')
                    ->label('Coupon')
                    ->formatStateUsing(fn (?string $state, Order $record): string => $state !== null
                        ? $state.' (-৳'.number_format(((int) $record->discount_poisha) / 100, 2).')'
                        : '—')
                    ->placeholder('—'),
                TextColumn::make('fee_poisha')
                    ->label('Fee')
                    ->formatStateUsing(fn (int $state): string => '৳'.number_format($state / 100, 2)),
                TextColumn::make('giftCode.code')
                    ->label('Gift Code')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'payment_submitted', 'pending' => 'warning',
                        'refunded', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'payment_submitted' => 'Payment Submitted',
                        'paid' => 'Paid',
                        'refunded' => 'Refunded',
                        'cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('type')
                    ->options([
                        'book' => 'Book',
                        'gift' => 'Gift',
                        'wallet_topup' => 'Account Balance Top-Up',
                        'subscription' => 'LearnVow Premium',
                    ]),
            ])
            ->recordActions([
                Action::make('invoice')
                    ->label('Invoice PDF')
                    ->url(fn (Order $record): string => route('orders.invoice', $record))
                    ->openUrlInNewTab(),
                Action::make('refund')
                    ->label('Refund')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => $record->status === 'paid')
                    ->authorize(fn (Order $record): bool => auth()->user()?->can('refund', $record) ?? false)
                    ->form([
                        Textarea::make('reason')
                            ->label('Refund Reason (Mandatory)')
                            ->helperText('7-day refund policy enforced for Admins (Super Admin may override). Reverses entitlements / gift code and records an audit log entry.')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(BillingService::class)->refundOrder(
                            order: $record,
                            admin: auth()->user(),
                            reason: (string) $data['reason'],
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
            'index' => ListOrders::route('/'),
        ];
    }
}
