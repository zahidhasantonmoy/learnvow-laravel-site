<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Category;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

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
                ->label(__('admin.categories.parent'))
                ->searchable()
                ->nullable()
                ->options(fn (?Category $record): array => Category::query()
                    ->when($record !== null, fn ($q) => $q->whereKeyNot($record->id))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all()),
            TextInput::make('name')
                ->label(__('admin.categories.name_form'))
                ->required()
                ->maxLength(120),
            TextInput::make('name_en')
                ->label(__('admin.categories.name_en_form'))
                ->maxLength(120),
            TextInput::make('slug')
                ->label(__('admin.categories.slug'))
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true),
            Textarea::make('description')
                ->label(__('admin.categories.description_bn'))
                ->rows(3),
            Textarea::make('description_en')
                ->label(__('admin.categories.description_en'))
                ->rows(3),
            TextInput::make('icon')
                ->label(__('admin.categories.icon'))
                ->maxLength(64),
            TextInput::make('sort_order')
                ->label(__('admin.categories.sort_order'))
                ->numeric()
                ->default(0),
            Toggle::make('is_active')
                ->label(__('admin.categories.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.categories.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('admin.categories.name_en'))
                    ->searchable(),
                TextColumn::make('slug')
                    ->label(__('admin.categories.slug'))
                    ->searchable(),
                TextColumn::make('books_count')
                    ->counts('books')
                    ->label(__('admin.categories.books'))
                    ->formatStateUsing(fn (int|string $state): string => BnNumeral::convert((string) $state)),
                TextColumn::make('sort_order')
                    ->label(__('admin.categories.sort_order'))
                    ->formatStateUsing(fn (int|string $state): string => BnNumeral::convert((string) $state))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('admin.categories.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->authorize(fn (Category $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->before(function (DeleteAction $action, Category $record): void {
                        if ($record->books()->exists()) {
                            Notification::make()
                                ->title(__('admin.categories.delete_blocked_in_use'))
                                ->danger()
                                ->send();
                            $action->halt();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
