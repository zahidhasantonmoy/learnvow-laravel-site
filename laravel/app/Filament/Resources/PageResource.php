<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Models\Page;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content_cms');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.pages');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.page_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.page_plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Page::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label(__('admin.pages.title'))
                ->required()
                ->maxLength(191),
            TextInput::make('title_bn')
                ->label(__('admin.pages.title_bn'))
                ->maxLength(191),
            TextInput::make('slug')
                ->label(__('admin.pages.slug'))
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true),
            Select::make('page_type')
                ->label(__('admin.pages.page_type'))
                ->required()
                ->options([
                    'static' => __('admin.pages.types.static'),
                    'legal' => __('admin.pages.types.legal'),
                    'faq' => __('admin.pages.types.faq'),
                    'guide' => __('admin.pages.types.guide'),
                ])
                ->default('static'),
            Textarea::make('body')
                ->label(__('admin.pages.body'))
                ->required()
                ->rows(6),
            Textarea::make('body_bn')
                ->label(__('admin.pages.body_bn'))
                ->rows(6),
            TextInput::make('meta_description')
                ->label(__('admin.pages.meta_description'))
                ->maxLength(320),
            TextInput::make('meta_description_bn')
                ->label(__('admin.pages.meta_description_bn'))
                ->maxLength(320),
            Toggle::make('is_published')
                ->label(__('admin.pages.is_published'))
                ->default(true),
            DateTimePicker::make('published_at')
                ->label(__('admin.pages.published_at'))
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.pages.title'))
                    ->description(fn (Page $record): string => (string) $record->slug)
                    ->limit(32)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('admin.pages.slug'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('page_type')
                    ->label(__('admin.pages.page_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::translateType($state)),
                IconColumn::make('is_published')
                    ->boolean()
                    ->label(__('admin.pages.is_published')),
                TextColumn::make('updated_at')
                    ->label(__('admin.pages.updated_at'))
                    ->formatStateUsing(fn (Carbon|string|null $state): string => self::formatDateTime($state))
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->authorize(fn (Page $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ]);
    }

    private static function translateType(string $state): string
    {
        $key = 'admin.pages.types.'.$state;
        $translated = __($key);

        return $translated !== $key ? $translated : ucfirst($state);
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
