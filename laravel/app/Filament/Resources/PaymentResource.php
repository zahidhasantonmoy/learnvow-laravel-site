<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages\ListPayments;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.payments');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.payment_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.payment_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Payment::query()
            ->where('method', 'manual')
            ->where('status', 'submitted')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order.type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'book' => 'info',
                        'gift' => 'success',
                        'wallet_topup' => 'warning',
                        'subscription' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->description(fn (Payment $record): string => (string) ($record->user?->phone ?? ''))
                    ->searchable(),
                TextColumn::make('provider')
                    ->label('Provider')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state)),
                TextColumn::make('trx_id')
                    ->label('TrxID')
                    ->copyable()
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('amount_poisha')
                    ->label('Submitted')
                    ->formatStateUsing(fn (int $state): string => '৳'.number_format($state / 100, 2))
                    ->description(fn (Payment $record): string => 'Expected: ৳'.number_format(((int) ($record->order?->total_poisha ?? 0)) / 100, 2)),
                TextColumn::make('flags')
                    ->label('Risk Flags')
                    ->state(function (Payment $record): string {
                        $flags = [];
                        if ($record->duplicate_trx_flagged) {
                            $flags[] = 'DUP TrxID ('.$record->duplicate_attempts_count.')';
                        }
                        if ($record->amount_mismatch) {
                            $flags[] = 'AMOUNT MISMATCH';
                        }

                        return $flags === [] ? 'Clean' : implode(' · ', $flags);
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Clean' ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'submitted', 'pending' => 'warning',
                        'rejected', 'refunded' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('verifier.name')
                    ->label('Reviewed By')
                    ->placeholder('Pending'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'submitted' => 'Submitted (Pending Review)',
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'rejected' => 'Rejected',
                        'refunded' => 'Refunded',
                    ]),
                SelectFilter::make('provider')
                    ->options([
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'wallet' => 'Account Balance',
                    ]),
                Filter::make('duplicate_flagged')
                    ->label('Duplicate TrxID Flagged')
                    ->query(fn (Builder $query): Builder => $query->where('duplicate_trx_flagged', true)),
                Filter::make('amount_mismatch')
                    ->label('Amount Mismatch')
                    ->query(fn (Builder $query): Builder => $query->where('amount_mismatch', true)),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->visible(fn (Payment $record): bool => $record->isPendingVerification())
                    ->authorize(fn (Payment $record): bool => auth()->user()?->can('verify', $record) ?? false)
                    ->form([
                        Textarea::make('note')
                            ->label('Verification Note (Mandatory)')
                            ->helperText('Confirm bKash/Nagad SMS receipt & exact amount match before approving.')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        app(BillingService::class)->approvePayment(
                            payment: $record,
                            admin: auth()->user(),
                            note: (string) $data['note'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    })
                    ->successRedirectUrl(fn (): string => static::getUrl('index')),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Payment $record): bool => $record->isPendingVerification())
                    ->authorize(fn (Payment $record): bool => auth()->user()?->can('verify', $record) ?? false)
                    ->form([
                        Textarea::make('note')
                            ->label('Rejection Reason (Mandatory)')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        app(BillingService::class)->rejectPayment(
                            payment: $record,
                            admin: auth()->user(),
                            note: (string) $data['note'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    })
                    ->successRedirectUrl(fn (): string => static::getUrl('index')),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
        ];
    }
}
