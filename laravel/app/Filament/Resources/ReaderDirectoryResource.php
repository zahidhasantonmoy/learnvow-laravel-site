<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReaderDirectoryResource\Pages\ListReaders;
use App\Models\User;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ReaderDirectoryResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'readers';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-identification';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.readers');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.reader_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.reader_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.readers.name'))
                    ->description(fn (User $record): string => (string) ($record->email ?? $record->phone ?? ''))
                    ->limit(24)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('admin.readers.phone'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label(__('admin.readers.email'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('roles.name')
                    ->label(__('admin.readers.roles'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateOption('role_names', $state)),
                TextColumn::make('plan')
                    ->label(__('admin.readers.plan'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateOption('plans', $state)),
                TextColumn::make('status')
                    ->label(__('admin.readers.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateOption('statuses', $state))
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'trial' => 'success',
                        'pending-approval', 'expired' => 'warning',
                        'suspended', 'banned' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label(__('admin.readers.joined'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => self::formatDateTime($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.readers.status'))
                    ->options(collect(User::ACCOUNT_STATUSES)
                        ->mapWithKeys(fn (string $status): array => [$status => self::translateOption('statuses', $status)])
                        ->all()),
                SelectFilter::make('plan')
                    ->label(__('admin.readers.plan'))
                    ->options([
                        'free' => __('admin.readers.plans.free'),
                        'pay_per_book' => __('admin.readers.plans.pay_per_book'),
                        'premium' => __('admin.readers.plans.premium'),
                    ]),
            ]);
    }

    private static function translateOption(string $group, string $state): string
    {
        $key = 'admin.readers.'.$group.'.'.$state;
        $translated = __($key);

        return $translated !== $key ? $translated : ucwords(str_replace(['_', '-'], ' ', $state));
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
            'index' => ListReaders::route('/'),
        ];
    }
}
