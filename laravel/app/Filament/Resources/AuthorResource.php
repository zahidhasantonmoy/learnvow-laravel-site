<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Filament\Resources\AuthorResource\Pages\ViewAuthor;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\User;
use App\Services\AuthorApplicationService;
use App\Services\AuthorStudioService;
use BackedEnum;
use Filament\Actions\Action;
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
                TextColumn::make('pen_name')->label('Pen Name')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Reader Account')->searchable(),
                TextColumn::make('user.phone')->label('Phone'),
                TextColumn::make('type')->badge(),
                TextColumn::make('revenue_share_pct')->label('Share %')->suffix('%'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'suspended' => 'Suspended',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->label('Approve')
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
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Author $record): bool => $record->status === 'pending')
                    ->authorize(fn (Author $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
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
                    ->label('Suspend Author')
                    ->color('danger')
                    ->visible(fn (Author $record): bool => $record->status === 'approved')
                    ->authorize(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->form([
                        Textarea::make('reason')
                            ->label('Suspension Reason')
                            ->helperText('Stops new sales immediately while existing buyers keep permanent access.')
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
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Author Profile & Account')
                ->columns(2)
                ->schema([
                    TextEntry::make('pen_name')->label('Pen Name'),
                    TextEntry::make('slug')->label('Public Slug'),
                    TextEntry::make('type')->badge(),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'approved' => 'success',
                            'pending' => 'warning',
                            'rejected', 'suspended' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('user.name')->label('Reader Account'),
                    TextEntry::make('user.email')->label('Email')->placeholder('—'),
                    TextEntry::make('user.phone')->label('Phone')->placeholder('—'),
                    TextEntry::make('revenue_share_pct')->label('Revenue Share')->suffix('%'),
                    TextEntry::make('bio')->label('Bio')->columnSpanFull()->placeholder('No bio provided.'),
                ]),
            Section::make('Payout & Verification Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('bkash_number')->label('bKash Payout Number')->placeholder('Not provided'),
                    TextEntry::make('bank_account_name')->label('Bank Account Name')->placeholder('—'),
                    TextEntry::make('bank_name')->label('Bank Name')->placeholder('—'),
                    TextEntry::make('bank_account_number')
                        ->label('Bank Account Number')
                        ->formatStateUsing(fn (?string $state): string => $state ? '••••'.substr($state, -4) : '—'),
                    TextEntry::make('nid_number')
                        ->label('NID / Verification Document')
                        ->formatStateUsing(fn (?string $state): string => $state ? 'Verified (••••'.substr($state, -4).')' : 'Not submitted'),
                    TextEntry::make('books_count')
                        ->label('Total Books')
                        ->state(fn (Author $record): int => $record->books()->count()),
                ]),
            Section::make('Approval & Audit History')
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')->label('Applied At')->dateTime(),
                    TextEntry::make('approved_at')->label('Approved At')->dateTime()->placeholder('Not yet approved'),
                    TextEntry::make('rejection_reason')->label('Rejection / Suspension Reason')->columnSpanFull()->placeholder('—'),
                    TextEntry::make('audit_history')
                        ->label('Recent Audit Events')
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
                                return 'No audit events recorded yet.';
                            }

                            return $events->map(fn (AuditLog $log): string => sprintf(
                                '%s — %s (by %s)',
                                $log->created_at?->format('Y-m-d H:i') ?? '—',
                                $log->action,
                                $log->actor?->name ?? 'System',
                            ))->implode("\n");
                        }),
                ]),
        ]);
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
