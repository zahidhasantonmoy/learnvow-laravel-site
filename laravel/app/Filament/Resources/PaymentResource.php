<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages\ListPayments;
use App\Models\Payment;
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

        return $count > 0 ? BnNumeral::convert($count) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label(__('admin.payments.order_number'))
                    ->fontFamily('mono')
                    ->description(fn (Payment $record): string => strtoupper((string) $record->provider).' · '.($record->trx_id ?: '—'))
                    ->searchable(['order.order_number', 'trx_id'])
                    ->sortable(),
                TextColumn::make('order.type')
                    ->label(__('admin.payments.type'))
                    ->badge()
                    ->formatStateUsing(function (?string $state): string {
                        if ($state === null || $state === '') {
                            return '—';
                        }
                        $t = __('admin.orders.types.'.$state);

                        return $t === 'admin.orders.types.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'book' => 'info',
                        'gift' => 'success',
                        'wallet_topup' => 'warning',
                        'subscription' => 'primary',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label(__('admin.payments.customer'))
                    ->description(fn (Payment $record): string => $record->user?->phone ? BnNumeral::convert($record->user->phone) : '')
                    ->searchable(),
                TextColumn::make('provider')
                    ->label(__('admin.payments.provider'))
                    ->badge()
                    ->formatStateUsing(function (?string $state): string {
                        if ($state === null || $state === '') {
                            return '—';
                        }
                        $key = strtolower($state);
                        $t = __('admin.payments.providers.'.$key);

                        return $t === 'admin.payments.providers.'.$key ? strtoupper($state) : $t;
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('trx_id')
                    ->label(__('admin.payments.trx_id'))
                    ->copyable()
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_poisha')
                    ->label(__('admin.payments.submitted'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state))
                    ->description(fn (Payment $record): string => __('admin.payments.expected', ['amount' => BnNumeral::formatMoney((int) ($record->order?->total_poisha ?? 0))])),
                TextColumn::make('flags')
                    ->label(__('admin.payments.risk_flags'))
                    ->state(function (Payment $record): string {
                        $flags = [];
                        if ($record->duplicate_trx_flagged) {
                            $flags[] = __('admin.payments.dup_trx', ['count' => BnNumeral::convert((int) $record->duplicate_attempts_count)]);
                        }
                        if ($record->amount_mismatch) {
                            $flags[] = __('admin.payments.amount_mismatch');
                        }

                        return $flags === [] ? __('admin.payments.clean') : implode(' · ', $flags);
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === __('admin.payments.clean') ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->label(__('admin.payments.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.payments.statuses.'.$state);

                        return $t === 'admin.payments.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'submitted', 'pending' => 'warning',
                        'rejected', 'refunded' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('verifier.name')
                    ->label(__('admin.payments.reviewed_by'))
                    ->placeholder(__('admin.payments.pending_placeholder'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('admin.payments.created_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.payments.status'))
                    ->options(fn (): array => [
                        'submitted' => __('admin.payments.statuses.submitted'),
                        'pending' => __('admin.payments.statuses.pending'),
                        'verified' => __('admin.payments.statuses.verified'),
                        'rejected' => __('admin.payments.statuses.rejected'),
                        'refunded' => __('admin.payments.statuses.refunded'),
                    ]),
                SelectFilter::make('provider')
                    ->label(__('admin.payments.provider'))
                    ->options(fn (): array => [
                        'bkash' => __('admin.payments.providers.bkash'),
                        'nagad' => __('admin.payments.providers.nagad'),
                        'wallet' => __('admin.payments.providers.wallet'),
                    ]),
                Filter::make('duplicate_flagged')
                    ->label(__('admin.payments.filter_duplicate'))
                    ->query(fn (Builder $query): Builder => $query->where('duplicate_trx_flagged', true)),
                Filter::make('amount_mismatch')
                    ->label(__('admin.payments.filter_mismatch'))
                    ->query(fn (Builder $query): Builder => $query->where('amount_mismatch', true)),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('approve')
                        ->label(__('admin.payments.approve'))
                        ->color('success')
                        ->visible(fn (Payment $record): bool => $record->isPendingVerification())
                        ->authorize(fn (Payment $record): bool => auth()->user()?->can('verify', $record) ?? false)
                        ->form([
                            Textarea::make('note')
                                ->label(__('admin.payments.verify_note'))
                                ->helperText(__('admin.payments.verify_help'))
                                ->required()
                                ->maxLength(1000),
                            Checkbox::make('confirm_amount_mismatch')
                                ->label(__('admin.payments.confirm_amount_mismatch'))
                                ->helperText(__('admin.payments.confirm_amount_mismatch_help'))
                                ->visible(fn (Payment $record): bool => (bool) $record->amount_mismatch)
                                ->required(fn (Payment $record): bool => (bool) $record->amount_mismatch)
                                ->accepted(fn (Payment $record): bool => (bool) $record->amount_mismatch),
                        ])
                        ->action(function (Payment $record, array $data): void {
                            app(BillingService::class)->approvePayment(
                                payment: $record,
                                admin: auth()->user(),
                                note: (string) $data['note'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                                allowAmountMismatch: (bool) ($data['confirm_amount_mismatch'] ?? false),
                            );
                        })
                        ->successRedirectUrl(fn (): string => static::getUrl('index')),
                    Action::make('reject')
                        ->label(__('admin.payments.reject'))
                        ->color('danger')
                        ->visible(fn (Payment $record): bool => $record->isPendingVerification())
                        ->authorize(fn (Payment $record): bool => auth()->user()?->can('verify', $record) ?? false)
                        ->form([
                            Textarea::make('note')
                                ->label(__('admin.payments.reject_note'))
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
            'index' => ListPayments::route('/'),
        ];
    }
}
