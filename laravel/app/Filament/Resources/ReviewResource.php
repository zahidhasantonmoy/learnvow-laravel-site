<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Review;
use App\Services\AdminOperationsService;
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

    protected static string | UnitEnum | null $navigationGroup = 'Support & Moderation';

    protected static ?string $navigationLabel = 'Review Moderation';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Review::class) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('book.title')->label('Book')->searchable(),
                TextColumn::make('user.name')->label('Reviewer')->searchable(),
                TextColumn::make('rating')->label('Rating')->formatStateUsing(fn (int $state): string => "{$state} / 5"),
                TextColumn::make('title')->limit(40)->placeholder('—'),
                TextColumn::make('body')->limit(60)->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'pending', 'hidden' => 'warning',
                        'removed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime()->sortable(),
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
