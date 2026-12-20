<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorPayoutResource\Pages\ListAuthorPayouts;
use App\Models\AuthorPayout;
use App\Models\User;
use App\Services\AuthorEarningService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AuthorPayoutResource extends Resource
{
    protected static ?string $model = AuthorPayout::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-currency-bangladeshi';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.author_payouts');
    }

    public static function getModelLabel(): string
    {
        return __('admin.payouts.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.payouts.plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function getNavigationBadge(): ?string
    {
        $requested = AuthorPayout::query()->where('status', 'requested')->count();

        return $requested > 0 ? BnNumeral::convert($requested) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('author.pen_name')
                    ->label(__('admin.payouts.author'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period_month')
                    ->label(__('admin.payouts.period'))
                    ->formatStateUsing(fn (?string $state): ?string => $state !== null ? BnNumeral::convert($state) : null)
                    ->sortable(),
                TextColumn::make('amount_poisha')
                    ->label(__('admin.payouts.amount'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state)),
                TextColumn::make('method')
                    ->label(__('admin.payouts.method'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->description(fn (AuthorPayout $record): ?string => static::maskDestination($record->destination_snapshot)),
                TextColumn::make('status')
                    ->label(__('admin.payouts.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.payouts.statuses.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'approved' => 'info',
                        'requested' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('trx_reference')
                    ->label(__('admin.payouts.reference'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('approver.name')
                    ->label(__('admin.payouts.approved_by'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('paid_at')
                    ->label(__('admin.payouts.paid_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.payouts.status'))
                    ->options(fn (): array => [
                        'requested' => __('admin.payouts.statuses.requested'),
                        'approved' => __('admin.payouts.statuses.approved'),
                        'paid' => __('admin.payouts.statuses.paid'),
                        'rejected' => __('admin.payouts.statuses.rejected'),
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('admin.payouts.approve'))
                    ->color('info')
                    ->visible(fn (AuthorPayout $record): bool => $record->status === 'requested')
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('note')->label(__('admin.payouts.approval_note'))->maxLength(500),
                    ])
                    ->action(function (AuthorPayout $record, array $data): void {
                        app(AuthorEarningService::class)->approvePayout(
                            payout: $record,
                            superAdmin: auth()->user(),
                            note: $data['note'] ?? null,
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('markPaid')
                    ->label(__('admin.payouts.mark_paid'))
                    ->color('success')
                    ->visible(fn (AuthorPayout $record): bool => in_array($record->status, ['approved', 'requested'], true))
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('markPaid', $record) ?? false)
                    ->form([
                        TextInput::make('trx_reference')
                            ->label(__('admin.payouts.bkash_ref_label'))
                            ->required()
                            ->maxLength(100),
                        Textarea::make('note')->label(__('admin.payouts.note'))->maxLength(500),
                    ])
                    ->action(function (AuthorPayout $record, array $data): void {
                        app(AuthorEarningService::class)->markPayoutPaid(
                            payout: $record,
                            superAdmin: auth()->user(),
                            trxReference: (string) $data['trx_reference'],
                            note: $data['note'] ?? null,
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('reject')
                    ->label(__('admin.payouts.reject'))
                    ->color('danger')
                    ->visible(fn (AuthorPayout $record): bool => in_array($record->status, ['requested', 'approved'], true))
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('reason')->label(__('admin.payouts.reject_reason_label'))->required()->maxLength(500),
                    ])
                    ->action(function (AuthorPayout $record, array $data): void {
                        app(AuthorEarningService::class)->rejectPayout(
                            payout: $record,
                            superAdmin: auth()->user(),
                            reason: (string) $data['reason'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
            ]);
    }

    private static function maskDestination(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $raw = trim($value);
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            $candidate = $decoded['number'] ?? $decoded['account'] ?? $decoded['phone'] ?? reset($decoded);
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $raw = trim((string) $candidate);
            }
        }

        $length = mb_strlen($raw);
        if ($length <= 5) {
            return str_repeat('•', $length);
        }

        return BnNumeral::convert(mb_substr($raw, 0, 3).'••••••'.mb_substr($raw, -2));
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
            'index' => ListAuthorPayouts::route('/'),
        ];
    }
}
