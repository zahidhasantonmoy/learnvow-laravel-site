<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorPromotionResource\Pages\ListAuthorPromotions;
use App\Models\AuthorPromotion;
use App\Models\User;
use App\Services\AuthorStudioService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class AuthorPromotionResource extends Resource
{
    protected static ?string $model = AuthorPromotion::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.promotions');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.promotion_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.promotion_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('book.title')
                    ->label(__('admin.promotions.book'))
                    ->description(fn (AuthorPromotion $record): string => (string) ($record->author?->pen_name ?? ''))
                    ->placeholder('—')
                    ->limit(24)
                    ->searchable(),
                TextColumn::make('author.pen_name')
                    ->label(__('admin.promotions.author'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('type')
                    ->label(__('admin.promotions.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateOption('types', $state)),
                TextColumn::make('discount_percent')
                    ->label(__('admin.promotions.discount'))
                    ->formatStateUsing(fn (int|string|null $state): string => $state === null ? '—' : BnNumeral::convert((string) $state).'%')
                    ->placeholder('—'),
                TextColumn::make('promo_price_poisha')
                    ->label(__('admin.promotions.promo_price'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : ($state === 0 ? __('admin.promotions.free') : BnNumeral::formatMoney($state))),
                TextColumn::make('starts_at')
                    ->label(__('admin.promotions.starts_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => self::formatDateTime($state))
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__('admin.promotions.ends_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => self::formatDateTime($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.promotions.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateOption('statuses', $state)),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.promotions.type'))
                    ->options([
                        'free_days' => __('admin.promotions.types.free_days'),
                        'discount' => __('admin.promotions.types.discount'),
                    ]),
                SelectFilter::make('status')
                    ->label(__('admin.promotions.status'))
                    ->options([
                        'scheduled' => __('admin.promotions.statuses.scheduled'),
                        'active' => __('admin.promotions.statuses.active'),
                        'ended' => __('admin.promotions.statuses.ended'),
                        'cancelled' => __('admin.promotions.statuses.cancelled'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('cancel')
                        ->label(__('admin.promotions.cancel'))
                        ->color('danger')
                        ->visible(fn (AuthorPromotion $record): bool => in_array($record->status, ['scheduled', 'active'], true))
                        ->authorize(fn (AuthorPromotion $record): bool => ($user = auth()->user()) !== null && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']))
                        ->requiresConfirmation()
                        ->action(function (AuthorPromotion $record): void {
                            app(AuthorStudioService::class)->cancelPromotion(
                                promotion: $record,
                                actor: auth()->user(),
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                ]),
            ]);
    }

    private static function translateOption(string $group, string $state): string
    {
        $key = 'admin.promotions.'.$group.'.'.$state;
        $translated = __($key);

        return $translated !== $key ? $translated : ucwords(str_replace('_', ' ', $state));
    }

    private static function formatDateTime(Carbon|string|null $state): string
    {
        if (! $state) {
            return '—';
        }

        $date = $state instanceof Carbon ? $state : Carbon::parse($state);
        if (app()->getLocale() === 'bn') {
            $months = [
                1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
                5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
                9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
            ];

            return BnNumeral::convert($date->format('d')).' '.$months[(int) $date->format('n')].' '.BnNumeral::convert($date->format('Y, H:i'));
        }

        return $date->format('d M Y, H:i');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuthorPromotions::route('/'),
        ];
    }
}
