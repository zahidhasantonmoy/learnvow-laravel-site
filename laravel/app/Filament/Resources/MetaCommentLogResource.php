<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MetaCommentLogResource\Pages\ListMetaCommentLogs;
use App\Models\MetaCommentLog;
use App\Services\Bot\MetaGraphSocialClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MetaCommentLogResource extends Resource
{
    protected static ?string $model = MetaCommentLog::class;

    protected static ?string $slug = 'meta-comment-logs';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return 'Meta Comment Logs';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['super-admin', 'admin', 'support']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('channel')->badge(),
                TextColumn::make('sender_name')->label('From')->default('Guest')->searchable(),
                TextColumn::make('message')->limit(50)->searchable(),
                TextColumn::make('book.title')->label('Book')->placeholder('—')->limit(25),
                TextColumn::make('intent')->badge(),
                TextColumn::make('action_taken')->badge(),
                IconColumn::make('private_dm_sent')->label('DM')->boolean(),
                IconColumn::make('is_hidden')->label('Hidden')->boolean(),
                TextColumn::make('created_at')->since(),
            ])
            ->filters([
                SelectFilter::make('intent')->options([
                    'buyer_price' => 'Buyer / Price',
                    'live_order' => 'Live #ORDER',
                    'free_books' => 'Free Books',
                    'pii_leak' => 'PII Leak',
                    'spam' => 'Spam',
                    'abuse' => 'Abuse',
                ]),
            ])
            ->recordActions([
                Action::make('unhide')
                    ->label('Unhide')
                    ->icon('heroicon-o-eye')
                    ->color('warning')
                    ->visible(fn (MetaCommentLog $record): bool => $record->is_hidden && $record->channel === 'facebook')
                    ->requiresConfirmation()
                    ->action(function (MetaCommentLog $record): void {
                        if (app(MetaGraphSocialClient::class)->hideComment($record->comment_id, false)) {
                            $record->forceFill(['is_hidden' => false, 'action_taken' => 'unhidden_by_admin'])->save();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMetaCommentLogs::route('/')];
    }
}
