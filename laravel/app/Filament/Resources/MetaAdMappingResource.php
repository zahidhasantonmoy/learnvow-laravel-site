<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MetaAdMappingResource\Pages\ManageMetaAdMappings;
use App\Models\MetaAdMapping;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

class MetaAdMappingResource extends Resource
{
    protected static ?string $model = MetaAdMapping::class;

    protected static ?string $slug = 'meta-ad-mappings';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return 'Meta Ad Mappings';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['super-admin', 'admin']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ad_id')->label('Meta Ad ID')->required()->maxLength(120),
            TextInput::make('ad_name')->label('Ad Label')->maxLength(160),
            Select::make('book_id')->label('Target Book')->relationship('book', 'title')->searchable()->preload(),
            Textarea::make('custom_welcome_text')->label('Bot Context Note')->rows(3),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ad_id')->searchable()->copyable(),
                TextColumn::make('ad_name')->placeholder('—'),
                TextColumn::make('book.title')->label('Book')->placeholder('—'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('updated_at')->since(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMetaAdMappings::route('/')];
    }
}
