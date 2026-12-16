<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorPromotionResource\Pages\ListAuthorPromotions;
use App\Models\AuthorPromotion;
use App\Models\User;
use App\Services\AuthorStudioService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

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
                TextColumn::make('book.title')->label('Book')->searchable(),
                TextColumn::make('author.pen_name')->label('Author')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('discount_percent')->label('Discount')->suffix('%')->placeholder('—'),
                TextColumn::make('promo_price_poisha')
                    ->label('Promo Price')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : ($state === 0 ? 'Free' : '৳'.number_format($state / 100, 2))),
                TextColumn::make('starts_at')->dateTime()->sortable(),
                TextColumn::make('ends_at')->dateTime()->sortable(),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('type')->options(['free_days' => 'Free Days', 'discount' => 'Discount Window']),
                SelectFilter::make('status')->options(['scheduled' => 'Scheduled', 'active' => 'Active', 'ended' => 'Ended', 'cancelled' => 'Cancelled']),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancel Promo')
                    ->color('danger')
                    ->visible(fn (AuthorPromotion $record): bool => in_array($record->status, ['scheduled', 'active'], true))
                    ->requiresConfirmation()
                    ->action(function (AuthorPromotion $record): void {
                        app(AuthorStudioService::class)->cancelPromotion(
                            promotion: $record,
                            actor: auth()->user(),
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
            'index' => ListAuthorPromotions::route('/'),
        ];
    }
}
