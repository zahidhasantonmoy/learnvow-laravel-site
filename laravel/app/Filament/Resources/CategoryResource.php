<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\EditAction;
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

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content_cms');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.categories');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.category_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.category_plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Category::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('parent_id')
                ->label('Parent Category')
                ->searchable()
                ->nullable()
                ->options(fn (?Category $record): array => Category::query()
                    ->when($record !== null, fn ($q) => $q->whereKeyNot($record->id))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all()),
            TextInput::make('name')
                ->label('Name (Bengali / Primary)')
                ->required()
                ->maxLength(120),
            TextInput::make('name_en')
                ->label('Name (English)')
                ->maxLength(120),
            TextInput::make('slug')
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true),
            Textarea::make('description')
                ->label('Description (Bengali)')
                ->rows(3),
            Textarea::make('description_en')
                ->label('Description (English)')
                ->rows(3),
            TextInput::make('icon')->maxLength(64),
            TextInput::make('sort_order')->numeric()->default(0),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('name_en')->label('English')->searchable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('books_count')->counts('books')->label('Books'),
                TextColumn::make('sort_order')->sortable(),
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
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
