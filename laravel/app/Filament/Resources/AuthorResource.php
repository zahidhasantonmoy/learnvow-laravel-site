<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Filament\Resources\AuthorResource\Pages\ViewAuthor;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\User;
use App\Services\AuthorApplicationService;
use App\Services\AuthorStudioService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.authors');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.author_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.author_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pen_name')
                    ->label(__('admin.authors.pen_name'))
                    ->description(fn (Author $record): ?string => $record->user?->phone ? BnNumeral::convert($record->user->phone) : null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('admin.authors.reader_account'))
                    ->searchable(),
                TextColumn::make('user.phone')
                    ->label(__('admin.authors.phone'))
                    ->formatStateUsing(fn (?string $state): ?string => $state ? BnNumeral::convert($state) : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('type')
                    ->label(__('admin.authors.type'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.authors.types.'.$state);

                        return $t === 'admin.authors.types.'.$state ? ucfirst($state) : $t;
                    }),
                TextColumn::make('revenue_share_pct')
                    ->label(__('admin.authors.share_pct'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert($state).'%'),
                TextColumn::make('status')
                    ->label(__('admin.authors.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.authors.statuses.'.$state);

                        return $t === 'admin.authors.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label(__('admin.authors.applied_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.authors.status'))
                    ->options(fn (): array => [
                        'pending' => __('admin.authors.statuses.pending'),
                        'approved' => __('admin.authors.statuses.approved'),
                        'rejected' => __('admin.authors.statuses.rejected'),
                        'suspended' => __('admin.authors.statuses.suspended'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    Action::make('approve')
                        ->label(__('admin.authors.approve'))
                        ->color('success')
                        ->visible(fn (Author $record): bool => $record->status === 'pending')
                        ->authorize(fn (Author $record): bool => auth()->user()?->can('approve', $record) ?? false)
                        ->requiresConfirmation()
                        ->action(function (Author $record): void {
                            app(AuthorApplicationService::class)->approve(
                                author: $record,
                                approver: auth()->user(),
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('reject')
                        ->label(__('admin.authors.reject'))
                        ->color('danger')
                        ->visible(fn (Author $record): bool => $record->status === 'pending')
                        ->authorize(fn (Author $record): bool => auth()->user()?->can('approve', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.authors.reject_reason'))
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Author $record, array $data): void {
                            app(AuthorApplicationService::class)->reject(
                                author: $record,
                                reviewer: auth()->user(),
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('suspend')
                        ->label(__('admin.authors.suspend'))
                        ->color('danger')
                        ->visible(fn (Author $record): bool => $record->status === 'approved')
                        ->authorize(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.authors.suspend_reason'))
                                ->helperText(__('admin.authors.suspend_help'))
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Author $record, array $data): void {
                            app(AuthorStudioService::class)->suspendAuthor(
                                author: $record,
                                superAdmin: auth()->user(),
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                ])->tooltip(__('admin.common.actions')),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.authors.section_profile'))
                ->columns(2)
                ->schema([
                    TextEntry::make('pen_name')->label(__('admin.authors.pen_name')),
                    TextEntry::make('slug')->label(__('admin.authors.slug')),
                    TextEntry::make('type')
                        ->label(__('admin.authors.type'))
                        ->badge()
                        ->formatStateUsing(function (string $state): string {
                            $t = __('admin.authors.types.'.$state);

                            return $t === 'admin.authors.types.'.$state ? ucfirst($state) : $t;
                        }),
                    TextEntry::make('status')
                        ->label(__('admin.authors.status'))
                        ->badge()
                        ->formatStateUsing(function (string $state): string {
                            $t = __('admin.authors.statuses.'.$state);

                            return $t === 'admin.authors.statuses.'.$state ? ucfirst($state) : $t;
                        })
                        ->color(fn (string $state): string => match ($state) {
                            'approved' => 'success',
                            'pending' => 'warning',
                            'rejected', 'suspended' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('user.name')->label(__('admin.authors.reader_account')),
                    TextEntry::make('user.email')->label(__('admin.authors.email'))->placeholder('—'),
                    TextEntry::make('user.phone')->label(__('admin.authors.phone'))->placeholder('—'),
                    TextEntry::make('revenue_share_pct')
                        ->label(__('admin.authors.revenue_share'))
                        ->formatStateUsing(fn ($state): string => BnNumeral::convert($state).'%'),
                    TextEntry::make('bio')
                        ->label(__('admin.authors.bio'))
                        ->columnSpanFull()
                        ->placeholder(__('admin.authors.no_bio')),
                ]),
            Section::make(__('admin.authors.section_payout'))
                ->columns(2)
                ->schema([
                    TextEntry::make('bkash_number')
                        ->label(__('admin.authors.bkash_number'))
                        ->formatStateUsing(fn (?string $state): string => $state
                            ? (auth()->user()?->isSuperAdmin() ? $state : '••••'.substr($state, -4))
                            : __('admin.authors.not_provided'))
                        ->placeholder(__('admin.authors.not_provided')),
                    TextEntry::make('bank_account_name')->label(__('admin.authors.bank_account_name'))->placeholder('—'),
                    TextEntry::make('bank_name')->label(__('admin.authors.bank_name'))->placeholder('—'),
                    TextEntry::make('bank_account_number')
                        ->label(__('admin.authors.bank_account_number'))
                        ->formatStateUsing(fn (?string $state): string => $state ? '••••'.substr($state, -4) : '—')
                        ->placeholder('—'),
                    TextEntry::make('nid_number')
                        ->label(__('admin.authors.nid'))
                        ->formatStateUsing(fn (?string $state): string => $state
                            ? __('admin.authors.verified_masked', ['masked' => '••••'.substr($state, -4)])
                            : __('admin.authors.not_submitted'))
                        ->placeholder(__('admin.authors.not_submitted')),
                    TextEntry::make('books_count')
                        ->label(__('admin.authors.total_books'))
                        ->state(fn (Author $record): string => BnNumeral::convert($record->books()->count())),
                ]),
            Section::make(__('admin.authors.section_history'))
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')
                        ->label(__('admin.authors.applied_at'))
                        ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null),
                    TextEntry::make('approved_at')
                        ->label(__('admin.authors.approved_at'))
                        ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                        ->placeholder(__('admin.authors.not_approved')),
                    TextEntry::make('rejection_reason')->label(__('admin.authors.reason_label'))->columnSpanFull()->placeholder('—'),
                    TextEntry::make('audit_history')
                        ->label(__('admin.authors.recent_audit'))
                        ->columnSpanFull()
                        ->state(function (Author $record): string {
                            $events = AuditLog::query()
                                ->where('subject_type', Author::class)
                                ->where('subject_id', $record->id)
                                ->with('actor')
                                ->latest('id')
                                ->limit(10)
                                ->get();

                            if ($events->isEmpty()) {
                                return __('admin.authors.no_audit');
                            }

                            return $events->map(fn (AuditLog $log): string => sprintf(
                                '%s — %s (%s)',
                                $log->created_at ? static::formatDateTime($log->created_at) : '—',
                                $log->action,
                                $log->actor?->name ?? __('admin.audit.system'),
                            ))->implode("\n");
                        }),
                ]),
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
            'index' => ListAuthors::route('/'),
            'view' => ViewAuthor::route('/{record}'),
        ];
    }
}
