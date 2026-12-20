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
                ->label(__('support.faqs.category'))
                ->options([
                    'general' => __('support.faqs.categories.general'),
                    'payments' => __('support.faqs.categories.payments'),
                    'subscription' => __('support.faqs.categories.subscription'),
                    'authors' => __('support.faqs.categories.authors'),
                    'print' => __('support.faqs.categories.print'),
                ])
                ->default('general')
                ->required(),
            TextInput::make('sort_order')
                ->label(__('support.faqs.sort_order'))
                ->numeric()
                ->default(0)
                ->required(),
            Toggle::make('is_published')
                ->label(__('support.faqs.published_help'))
                ->default(true),
            TextInput::make('question_en')
                ->label(__('support.faqs.question_en'))
                ->required()
                ->maxLength(255),
            Textarea::make('answer_en')
                ->label(__('support.faqs.answer_en'))
                ->required()
                ->rows(4),
            TextInput::make('question_bn')
                ->label(__('support.faqs.question_bn'))
                ->required()
                ->maxLength(255),
            Textarea::make('answer_bn')
                ->label(__('support.faqs.answer_bn'))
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
                TextColumn::make('category')
                    ->label(__('support.faqs.category'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $key = strtolower($state);
                        $translated = __('support.faqs.categories.'.$key);

                        return $translated === 'support.faqs.categories.'.$key ? ucfirst($state) : $translated;
                    }),
                TextColumn::make('question_en')
                    ->label(__('support.faqs.question_en'))
                    ->description(fn (Faq $record): ?string => $record->question_bn ?: null)
                    ->searchable(['question_en', 'question_bn'])
                    ->limit(55),
                TextColumn::make('question_bn')
                    ->label(__('support.faqs.question_bn'))
                    ->searchable()
                    ->limit(55)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_published')->boolean()->label(__('support.faqs.published')),
                TextColumn::make('updated_at')
                    ->label(__('support.faqs.updated_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    private static function formatDateTime($date): string
    {
        $monthsBn = [
            1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
            5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
            9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
        ];

        if (app()->getLocale() === 'bn') {
            return BnNumeral::convert($date->format('d')).' '.$monthsBn[(int) $date->format('n')].' '.BnNumeral::convert($date->format('Y, H:i'));
        }

        return $date->format('d M Y, H:i');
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
