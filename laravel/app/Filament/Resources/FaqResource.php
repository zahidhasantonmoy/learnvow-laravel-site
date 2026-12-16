<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\FaqResource\Pages\EditFaq;
use App\Filament\Resources\FaqResource\Pages\ListFaqs;
use App\Models\Faq;
use App\Support\BnNumeral;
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
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $slug = 'faqs';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.faqs');
    }

    public static function getModelLabel(): string
    {
        return __('support.faqs.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support.faqs.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Faq::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('category')
                ->options([
                    'general' => 'General',
                    'payments' => 'Payments & Billing',
                    'subscription' => 'LearnVow Premium',
                    'authors' => 'Authors & Royalties',
                    'print' => 'Print & Delivery',
                ])
                ->default('general')
                ->required(),
            TextInput::make('sort_order')
                ->numeric()
                ->default(0)
                ->required(),
            Toggle::make('is_published')
                ->label('Published on /en/help & /bn/help')
                ->default(true),
            TextInput::make('question_en')
                ->label('Question (English)')
                ->required()
                ->maxLength(255),
            Textarea::make('answer_en')
                ->label('Answer (English)')
                ->required()
                ->rows(4),
            TextInput::make('question_bn')
                ->label('Question (বাংলা)')
                ->required()
                ->maxLength(255),
            Textarea::make('answer_bn')
                ->label('Answer (বাংলা)')
                ->required()
                ->rows(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('support.faqs.sort_order'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state))
                    ->sortable(),
                TextColumn::make('category')->label(__('support.faqs.category'))->badge(),
                TextColumn::make('question_en')->label(__('support.faqs.question_en'))->searchable()->limit(55),
                TextColumn::make('question_bn')->label(__('support.faqs.question_bn'))->searchable()->limit(55),
                IconColumn::make('is_published')->boolean()->label(__('support.faqs.published')),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
