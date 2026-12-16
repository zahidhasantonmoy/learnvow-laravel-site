<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Review;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.reviews');
    }

    public static function getModelLabel(): string
    {
        return __('support.reviews.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support.reviews.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Review::class) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('book.title')->label(__('support.reviews.book'))->searchable(),
                TextColumn::make('user.name')->label(__('support.reviews.reviewer'))->searchable(),
                TextColumn::make('rating')
                    ->label(__('support.reviews.rating'))
                    ->formatStateUsing(fn (int $state): string => '★ '.BnNumeral::convert($state).' / '.BnNumeral::convert(5)),
                TextColumn::make('title')->label(__('support.reviews.title'))->limit(40)->placeholder('—'),
                TextColumn::make('body')->label(__('support.reviews.body'))->limit(60)->wrap(),
                TextColumn::make('status')
                    ->label(__('support.reviews.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('support.reviews.statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'pending', 'hidden' => 'warning',
                        'removed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('support.reviews.created_at'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'published' => 'Published',
                        'pending' => 'Pending',
                        'hidden' => 'Hidden',
                        'removed' => 'Removed',
                    ]),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->color('success')
                    ->visible(fn (Review $record): bool => $record->status !== 'published')
                    ->authorize(fn (Review $record): bool => auth()->user()?->can('moderate', $record) ?? false)
                    ->action(function (Review $record): void {
                        app(AdminOperationsService::class)->moderateReview(
                            review: $record,
                            actor: auth()->user(),
                            status: 'published',
                            note: 'Approved / restored via review moderation',
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('hide')
                    ->label('Hide')
                    ->color('warning')
                    ->visible(fn (Review $record): bool => $record->status !== 'hidden')
                    ->authorize(fn (Review $record): bool => auth()->user()?->can('moderate', $record) ?? false)
                    ->form([
                        Textarea::make('note')->label('Moderation Note')->required()->maxLength(500),
                    ])
                    ->action(function (Review $record, array $data): void {
                        app(AdminOperationsService::class)->moderateReview(
                            review: $record,
                            actor: auth()->user(),
                            status: 'hidden',
                            note: (string) $data['note'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('remove')
                    ->label('Remove')
                    ->color('danger')
                    ->visible(fn (Review $record): bool => $record->status !== 'removed')
                    ->authorize(fn (Review $record): bool => auth()->user()?->can('moderate', $record) ?? false)
                    ->form([
                        Textarea::make('note')->label('Removal Reason')->required()->maxLength(500),
                    ])
                    ->action(function (Review $record, array $data): void {
                        app(AdminOperationsService::class)->moderateReview(
                            review: $record,
                            actor: auth()->user(),
                            status: 'removed',
                            note: (string) $data['note'],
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
            'index' => ListReviews::route('/'),
        ];
    }
}
