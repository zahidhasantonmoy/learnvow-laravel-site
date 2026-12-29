<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages\CreateBanner;
use App\Filament\Resources\BannerResource\Pages\EditBanner;
use App\Filament\Resources\BannerResource\Pages\ListBanners;
use App\Models\Banner;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-photo';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content_cms');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.banners');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.banner_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.banner_plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Banner::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label(__('admin.banners.title'))
                ->required()
                ->maxLength(191),
            TextInput::make('title_bn')
                ->label(__('admin.banners.title_bn'))
                ->maxLength(191),
            TextInput::make('subtitle')
                ->label(__('admin.banners.subtitle'))
                ->maxLength(255),
            TextInput::make('subtitle_bn')
                ->label(__('admin.banners.subtitle_bn'))
                ->maxLength(255),
            TextInput::make('image_url')
                ->label(__('admin.banners.image_url'))
                ->maxLength(500)
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! filled($value)) {
                        return;
                    }
                    $trimmed = trim((string) $value);
                    $isSafe = str_starts_with($trimmed, 'https://')
                        || str_starts_with($trimmed, 'http://')
                        || (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//'));
                    if (! $isSafe) {
                        $fail(__('admin.banners.invalid_url_scheme'));
                    }
                }),
            FileUpload::make('image_upload')
                ->label(__('admin.banners.image_upload'))
                ->image()
                ->disk('public')
                ->directory('banners')
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function ($state, callable $set): void {
                    if ($state) {
                        $set('image_url', '/storage/'.ltrim((string) $state, '/'));
                    }
                }),
            TextInput::make('link_url')
                ->label(__('admin.banners.link_url'))
                ->maxLength(500)
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! filled($value)) {
                        return;
                    }
                    $trimmed = trim((string) $value);
                    $isSafe = str_starts_with($trimmed, 'https://')
                        || str_starts_with($trimmed, 'http://')
                        || (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//'));
                    if (! $isSafe) {
                        $fail(__('admin.banners.invalid_url_scheme'));
                    }
                }),
            Select::make('placement')
                ->label(__('admin.banners.placement'))
                ->required()
                ->options([
                    'home_hero' => __('admin.banners.placements.home_hero'),
                    'home_mid' => __('admin.banners.placements.home_mid'),
                    'catalog_top' => __('admin.banners.placements.catalog_top'),
                ])
                ->default('home_hero'),
            TextInput::make('sort_order')
                ->label(__('admin.banners.sort_order'))
                ->numeric()
                ->default(0),
            DateTimePicker::make('starts_at')
                ->label(__('admin.banners.starts_at'))
                ->nullable(),
            DateTimePicker::make('ends_at')
                ->label(__('admin.banners.ends_at'))
                ->nullable()
                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                    $startsAt = $get('starts_at');
                    if (filled($startsAt) && filled($value) && Carbon::parse((string) $value)->lessThanOrEqualTo(Carbon::parse((string) $startsAt))) {
                        $fail(__('admin.banners.ends_after_starts_error'));
                    }
                }),
            Toggle::make('is_active')
                ->label(__('admin.banners.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.banners.title'))
                    ->limit(28)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('placement')
                    ->label(__('admin.banners.placement'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translatePlacement($state)),
                TextColumn::make('sort_order')
                    ->label(__('admin.banners.sort_order'))
                    ->formatStateUsing(fn (int|string $state): string => BnNumeral::convert((string) $state))
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label(__('admin.banners.starts_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => $state ? self::formatDateTime($state) : __('admin.banners.immediate'))
                    ->placeholder(__('admin.banners.immediate')),
                TextColumn::make('ends_at')
                    ->label(__('admin.banners.ends_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => $state ? self::formatDateTime($state) : __('admin.banners.open'))
                    ->placeholder(__('admin.banners.open')),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('admin.banners.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->authorize(fn (Banner $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ]);
    }

    private static function translatePlacement(string $state): string
    {
        $key = 'admin.banners.placements.'.$state;
        $translated = __($key);

        return $translated !== $key ? $translated : ucwords(str_replace('_', ' ', $state));
    }

    private static function formatDateTime(Carbon|string $state): string
    {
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
            'index' => ListBanners::route('/'),
            'create' => CreateBanner::route('/create'),
            'edit' => EditBanner::route('/{record}/edit'),
        ];
    }
}
