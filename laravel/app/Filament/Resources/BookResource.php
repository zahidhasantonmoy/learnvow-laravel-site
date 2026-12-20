<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookResource\Pages\ListBooks;
use App\Models\Book;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Services\AuthorStudioService;
use App\Support\BnNumeral;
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
                    ->label(__('admin.books.title'))
                    ->limit(38)
                    ->wrap()
                    ->description(fn (Book $record): string => \Illuminate\Support\Str::limit((string) ($record->title_en ?? ''), 42))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('author.pen_name')
                    ->label(__('admin.books.author'))
                    ->limit(24)
                    ->searchable(),
                TextColumn::make('book_type')
                    ->label(__('admin.books.format'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.books.types.'.$state);

                        return $t === 'admin.books.types.'.$state ? ucfirst($state) : $t;
                    }),
                TextColumn::make('price_bdt')
                    ->label(__('admin.books.price'))
                    ->formatStateUsing(fn (int $state, Book $record): string => BnNumeral::formatBookPrice($state, (bool) $record->is_free)),
                TextColumn::make('files_count')
                    ->counts('files')
                    ->label(__('admin.books.files'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state))
                    ->toggleable(),
                TextColumn::make('is_preorder')
                    ->label(__('admin.books.preorder'))
                    ->formatStateUsing(fn (bool $state, Book $record): string => $state && $record->release_at
                        ? __('admin.books.releases', ['date' => BnNumeral::convert($record->release_at->format('d M Y'))])
                        : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('admin.books.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.books.statuses.'.$state);

                        return $t === 'admin.books.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'in_review' => 'warning',
                        'draft' => 'gray',
                        'rejected', 'taken_down' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('updated_at')
                    ->label(__('admin.books.updated_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? BnNumeral::convert($state->format('d M Y, H:i')) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.books.status'))
                    ->options(fn (): array => [
                        'in_review' => __('admin.books.statuses.in_review'),
                        'draft' => __('admin.books.statuses.draft'),
                        'published' => __('admin.books.statuses.published'),
                        'rejected' => __('admin.books.statuses.rejected'),
                        'taken_down' => __('admin.books.statuses.taken_down'),
                    ]),
                SelectFilter::make('book_type')
                    ->label(__('admin.books.format'))
                    ->options(fn (): array => [
                        'ebook' => __('admin.books.types.ebook'),
                        'audiobook' => __('admin.books.types.audiobook'),
                        'both' => __('admin.books.types.both'),
                    ]),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label(__('admin.books.inspect'))
                    ->tooltip(__('admin.books.inspect_tooltip'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(fn (Book $record): string => __('admin.books.modal_heading', ['title' => $record->title]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin.common.close'))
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
                        ->label(__('admin.books.approve'))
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
                        ->label(__('admin.books.reject'))
                        ->color('danger')
                        ->visible(fn (Book $record): bool => $record->status === 'in_review')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('approve', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.books.reject_reason'))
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
                        ->label(__('admin.books.hide'))
                        ->color('warning')
                        ->visible(fn (Book $record): bool => $record->status === 'published')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('hideReported', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.books.hide_reason'))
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
                        ->label(__('admin.books.unhide'))
                        ->color('success')
                        ->visible(fn (Book $record): bool => $record->status === 'taken_down')
                        ->authorize(fn (Book $record): bool => auth()->user()?->can('hideReported', $record) ?? false)
                        ->form([
                            Textarea::make('reason')
                                ->label(__('admin.books.unhide_reason'))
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
                ])->tooltip(__('admin.common.actions')),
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
