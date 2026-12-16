<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages\CreateBanner;
use App\Filament\Resources\BannerResource\Pages\EditBanner;
use App\Filament\Resources\BannerResource\Pages\ListBanners;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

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
            TextInput::make('title')->required()->maxLength(191),
            TextInput::make('title_bn')->label('Title (Bengali)')->maxLength(191),
            TextInput::make('subtitle')->maxLength(255),
            TextInput::make('subtitle_bn')->label('Subtitle (Bengali)')->maxLength(255),
            TextInput::make('image_url')
                ->label('Banner Image URL (or upload below)')
                ->maxLength(500),
            FileUpload::make('image_upload')
                ->label('Upload Banner Image (JPG/PNG/WebP)')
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
            TextInput::make('link_url')->maxLength(500),
            Select::make('placement')
                ->required()
                ->options([
                    'home_hero' => 'Home Hero',
                    'home_mid' => 'Home Mid',
                    'catalog_top' => 'Catalog Top',
                ])
                ->default('home_hero'),
            TextInput::make('sort_order')->numeric()->default(0),
            DateTimePicker::make('starts_at')->nullable(),
            DateTimePicker::make('ends_at')->nullable(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('placement')->badge(),
                TextColumn::make('sort_order')->sortable(),
                TextColumn::make('starts_at')->dateTime()->placeholder('Immediate'),
                TextColumn::make('ends_at')->dateTime()->placeholder('Open'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListBanners::route('/'),
            'create' => CreateBanner::route('/create'),
            'edit' => EditBanner::route('/{record}/edit'),
        ];
    }
}
