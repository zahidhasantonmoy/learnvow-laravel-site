<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BotConversationResource\Pages\ListBotConversations;
use App\Models\BotConversation;
use App\Models\BotUserLink;
use App\Services\Bot\MetaMessengerClient;
use App\Services\Bot\TelegramAlertService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class BotConversationResource extends Resource
{
    protected static ?string $model = BotConversation::class;

    protected static ?string $slug = 'bot-conversations';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return 'AI Bot Chats';
    }

    public static function getModelLabel(): string
    {
        return 'Bot Conversation';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Bot Conversations';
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

    public static function getNavigationBadge(): ?string
    {
        $count = BotConversation::query()->where('mode', BotConversation::MODE_HUMAN_HANDOFF)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('meta.profile_pic')
                    ->label('')
                    ->circular()
                    ->size(34)
                    ->defaultImageUrl('https://vynixcore.top/favicon.ico'),
                TextColumn::make('channel')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        BotConversation::CHANNEL_MESSENGER => 'info',
                        BotConversation::CHANNEL_WHATSAPP => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->default(fn (BotConversation $record): string => $record->external_user_id)
                    ->description(fn (BotConversation $record): string => $record->user?->email ?: ($record->user?->phone ?: $record->external_user_id))
                    ->searchable(['customer_name', 'external_user_id']),
                TextColumn::make('mode')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        BotConversation::MODE_BOT_ACTIVE => 'success',
                        BotConversation::MODE_HUMAN_HANDOFF => 'warning',
                        BotConversation::MODE_BLOCKED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('handoff_reason')
                    ->label('Handoff Reason')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('last_user_message_at')
                    ->label('Last Message')
                    ->since()
                    ->sortable(),
                TextColumn::make('messages_count')
                    ->counts('messages')
                    ->label('Msgs'),
            ])
            ->filters([
                SelectFilter::make('channel')
                    ->options([
                        BotConversation::CHANNEL_MESSENGER => 'Messenger',
                        BotConversation::CHANNEL_WHATSAPP => 'WhatsApp',
                    ]),
                SelectFilter::make('mode')
                    ->options([
                        BotConversation::MODE_BOT_ACTIVE => 'Bot Active',
                        BotConversation::MODE_HUMAN_HANDOFF => 'Human Handoff',
                        BotConversation::MODE_BLOCKED => 'Blocked',
                    ]),
            ])
            ->recordActions([
                Action::make('openInMeta')
                    ->label('Open Chat')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->visible(fn (BotConversation $record): bool => $record->channel === BotConversation::CHANNEL_MESSENGER)
                    ->url(fn (BotConversation $record): string => app(TelegramAlertService::class)->directChatUrl($record), shouldOpenInNewTab: true),
                Action::make('viewTranscript')
                    ->label('Transcript')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (BotConversation $record): string => ucfirst($record->channel).' Transcript — '.($record->customer_name ?: $record->external_user_id))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (BotConversation $record): View => view('filament.bot-transcript', [
                        'conversation' => $record->load(['messages', 'user']),
                    ])),
                Action::make('pauseBot')
                    ->label('Take Over')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (BotConversation $record): bool => $record->mode === BotConversation::MODE_BOT_ACTIVE)
                    ->requiresConfirmation()
                    ->action(function (BotConversation $record): void {
                        $record->forceFill([
                            'mode' => BotConversation::MODE_HUMAN_HANDOFF,
                            'handoff_at' => now(),
                            'handoff_reason' => 'Taken over by '.(auth()->user()?->name ?: 'Admin'),
                        ])->save();

                        if ($record->channel === BotConversation::CHANNEL_MESSENGER) {
                            app(MetaMessengerClient::class)->passThreadControlToInbox($record->external_user_id, 'admin_takeover');
                        }
                    }),
                Action::make('resumeBot')
                    ->label('Resume Bot')
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->visible(fn (BotConversation $record): bool => $record->mode !== BotConversation::MODE_BOT_ACTIVE)
                    ->requiresConfirmation()
                    ->action(function (BotConversation $record): void {
                        $record->forceFill([
                            'mode' => BotConversation::MODE_BOT_ACTIVE,
                            'resumed_by' => auth()->id(),
                            'handoff_reason' => null,
                        ])->save();

                        if ($record->channel === BotConversation::CHANNEL_MESSENGER) {
                            app(MetaMessengerClient::class)->takeThreadControl($record->external_user_id, 'admin_resumed');
                        }
                    }),
                Action::make('unlinkUser')
                    ->label('Unlink User')
                    ->icon('heroicon-o-link-slash')
                    ->color('danger')
                    ->visible(fn (BotConversation $record): bool => $record->user_id !== null)
                    ->requiresConfirmation()
                    ->action(function (BotConversation $record): void {
                        BotUserLink::query()
                            ->where('channel', $record->channel)
                            ->where('external_user_id', $record->external_user_id)
                            ->delete();

                        $record->forceFill(['user_id' => null])->save();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBotConversations::route('/'),
        ];
    }
}
