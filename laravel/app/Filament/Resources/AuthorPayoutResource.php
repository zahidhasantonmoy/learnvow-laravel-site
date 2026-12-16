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

/**
 * Admin can VIEW author payout requests; ONLY Super Admin can approve, reject, or mark paid.
 */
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
                    ->sortable(),
                TextColumn::make('amount_poisha')
                    ->label(__('admin.payouts.amount'))
                    ->formatStateUsing(fn (int $state): string => BnNumeral::formatMoney($state)),
                TextColumn::make('method')
                    ->label(__('admin.payouts.method'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('status')
                    ->label(__('admin.payouts.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'approved' => 'info',
                        'requested' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('trx_reference')
                    ->label(__('admin.payouts.reference'))
                    ->placeholder('—'),
                TextColumn::make('approver.name')
                    ->label(__('admin.payouts.approve'))
                    ->placeholder('—'),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'requested' => 'Requested',
                        'approved' => 'Approved',
                        'paid' => 'Paid',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve (Super Admin)')
                    ->color('info')
                    ->visible(fn (AuthorPayout $record): bool => $record->status === 'requested')
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('note')->label('Approval Note')->maxLength(500),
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
                    ->label('Mark Paid (Super Admin)')
                    ->color('success')
                    ->visible(fn (AuthorPayout $record): bool => in_array($record->status, ['approved', 'requested'], true))
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('markPaid', $record) ?? false)
                    ->form([
                        TextInput::make('trx_reference')
                            ->label('bKash Disbursement Reference')
                            ->required()
                            ->maxLength(100),
                        Textarea::make('note')->label('Note')->maxLength(500),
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
                    ->label('Reject (Super Admin)')
                    ->color('danger')
                    ->visible(fn (AuthorPayout $record): bool => in_array($record->status, ['requested', 'approved'], true))
                    ->authorize(fn (AuthorPayout $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('reason')->label('Rejection Reason')->required()->maxLength(500),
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
