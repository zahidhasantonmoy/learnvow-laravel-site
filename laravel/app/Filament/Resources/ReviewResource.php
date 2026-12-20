<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Review;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
                TextColumn::make('book.title')
                    ->label(__('support.reviews.book'))
                    ->description(fn (Review $record): ?string => $record->title ? (string) $record->title : null)
                    ->searchable(['book.title', 'title']),
                TextColumn::make('user.name')->label(__('support.reviews.reviewer'))->searchable(),
                TextColumn::make('rating')
                    ->label(__('support.reviews.rating'))
                    ->formatStateUsing(fn (int $state): string => '★ '.BnNumeral::convert($state).' / '.BnNumeral::convert(5)),
                TextColumn::make('title')
                    ->label(__('support.reviews.title'))
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('body')->label(__('support.reviews.body'))->limit(50)->wrap(),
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
                TextColumn::make('created_at')
                    ->label(__('support.reviews.created_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('support.reviews.status'))
                    ->options([
                        'published' => __('support.reviews.statuses.published'),
                        'pending' => __('support.reviews.statuses.pending'),
                        'hidden' => __('support.reviews.statuses.hidden'),
                        'removed' => __('support.reviews.statuses.removed'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('publish')
                        ->label(__('support.reviews.publish'))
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
                        ->label(__('support.reviews.hide'))
                        ->color('warning')
                        ->visible(fn (Review $record): bool => $record->status !== 'hidden')
                        ->authorize(fn (Review $record): bool => auth()->user()?->can('moderate', $record) ?? false)
                        ->form([
                            Textarea::make('note')->label(__('support.reviews.moderation_note'))->required()->maxLength(500),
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
                        ->label(__('support.reviews.remove'))
                        ->color('danger')
                        ->visible(fn (Review $record): bool => $record->status !== 'removed')
                        ->authorize(fn (Review $record): bool => auth()->user()?->can('moderate', $record) ?? false)
                        ->form([
                            Textarea::make('note')->label(__('support.reviews.removal_reason'))->required()->maxLength(500),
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
            'index' => ListReviews::route('/'),
        ];
    }
}
