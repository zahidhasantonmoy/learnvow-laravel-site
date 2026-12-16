<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookResource\Pages\ListBooks;
use App\Models\Book;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Services\AuthorStudioService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use UnitEnum;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.books');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.book_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.book_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Book::query()->where('status', 'in_review')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->limit(38)
                    ->wrap()
                    ->description(fn (Book $record): string => \Illuminate\Support\Str::limit((string) ($record->title_en ?? ''), 42))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('author.pen_name')
                    ->label('Author')
                    ->limit(24)
                    ->searchable(),
                TextColumn::make('book_type')
                    ->label('Format')
                    ->badge(),
                TextColumn::make('price_bdt')
                    ->label('Price')
                    ->formatStateUsing(fn (int $state, Book $record): string => $record->is_free ? 'Free' : '৳'.number_format($state / 100, 2)),
                TextColumn::make('files_count')
                    ->counts('files')
                    ->label('Files')
                    ->toggleable(),
                TextColumn::make('is_preorder')
                    ->label('Pre-Order')
                    ->formatStateUsing(fn (bool $state, Book $record): string => $state && $record->release_at ? 'Releases '.$record->release_at->format('d M Y') : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'in_review' => 'warning',
                        'draft' => 'gray',
                        'rejected', 'taken_down' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'in_review' => 'In Review',
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'rejected' => 'Rejected',
                        'taken_down' => 'Taken Down',
                    ]),
                SelectFilter::make('book_type')
                    ->options([
                        'ebook' => 'eBook',
                        'audiobook' => 'Audiobook',
                        'both' => 'eBook + Audiobook',
                    ]),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Inspect')
                    ->tooltip('Inspect Files & Metadata')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(fn (Book $record): string => 'Metadata & File Check: '.$record->title)
                    ->modalSubmitAction(false)
                    ->modalContent(function (Book $record): View {
                        $record->loadMissing(['author', 'category', 'files']);

                        return view('filament.modals.book-preview', [
                            'book' => $record,
                            'files' => $record->files,
                            'chapterCount' => $record->chapters()->count(),
                        ]);
                    }),
                ActionGroup::make([
                    Action::make('approve')
                        ->label('Approve & Publish')
                        ->color('success')
                        ->visible(fn (Book $record): bool => in_array($record->status, ['in_review', 'draft', 'rejected'], true))
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('approve', $record) ?? false)
                        ->requiresConfirmation()
                        ->action(function (Book $record): void {
                            app(AuthorStudioService::class)->approveBook(
                                book: $record,
                                admin: auth()->user(),
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('reject')
                        ->label('Reject')
                        ->color('danger')
                        ->visible(fn (Book $record): bool => $record->status === 'in_review')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('approve', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label('Rejection Reason')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Book $record, array $data): void {
                            app(AuthorStudioService::class)->rejectBook(
                                book: $record,
                                admin: auth()->user(),
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('hide')
                        ->label('Hide / Takedown')
                        ->color('warning')
                        ->visible(fn (Book $record): bool => $record->status === 'published')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('hideReported', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label('Moderation / Takedown Reason')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Book $record, array $data): void {
                            app(AdminOperationsService::class)->toggleBookVisibility(
                                book: $record,
                                actor: auth()->user(),
                                hide: true,
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('unhide')
                        ->label('Restore / Unhide')
                        ->color('success')
                        ->visible(fn (Book $record): bool => $record->status === 'taken_down')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('hideReported', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label('Restore Note')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Book $record, array $data): void {
                            app(AdminOperationsService::class)->toggleBookVisibility(
                                book: $record,
                                actor: auth()->user(),
                                hide: false,
                                reason: (string) $data['reason'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                ])->label('Actions'),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListBooks::route('/'),
        ];
    }
}
