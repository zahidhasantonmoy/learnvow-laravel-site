<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Models\Page;
use BackedEnum;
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
use UnitEnum;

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
            TextInput::make('title')->required()->maxLength(191),
            TextInput::make('title_bn')->label('Title (Bengali)')->maxLength(191),
            TextInput::make('slug')->required()->maxLength(120)->unique(ignoreRecord: true),
            Select::make('page_type')
                ->required()
                ->options([
                    'static' => 'Static',
                    'legal' => 'Legal',
                    'faq' => 'FAQ',
                    'guide' => 'Guide',
                ])
                ->default('static'),
            Textarea::make('body')->required()->rows(6),
            Textarea::make('body_bn')->label('Body (Bengali)')->rows(6),
            TextInput::make('meta_description')->maxLength(320),
            TextInput::make('meta_description_bn')->maxLength(320),
            Toggle::make('is_published')->default(true),
            DateTimePicker::make('published_at')->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('page_type')->badge(),
                IconColumn::make('is_published')->boolean()->label('Published'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
