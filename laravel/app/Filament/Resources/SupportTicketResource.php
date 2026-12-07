<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupportTicketResource\Pages\CreateSupportTicket;
use App\Filament\Resources\SupportTicketResource\Pages\ListSupportTickets;
use App\Filament\Resources\SupportTicketResource\Pages\ViewSupportTicket;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use UnitEnum;

class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static string | UnitEnum | null $navigationGroup = 'Support & Moderation';

    protected static ?string $navigationLabel = 'Support Conversations';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', SupportTicket::class) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = SupportTicket::query()->whereIn('status', ['open', 'escalated'])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Reader Account (Optional)')
                ->options(fn (): array => User::query()->orderBy('name')->limit(100)->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
            TextInput::make('requester_name')
                ->label('Requester Name')
                ->required()
                ->maxLength(120),
            TextInput::make('requester_email')
                ->label('Requester Email / Phone')
                ->maxLength(191),
            TextInput::make('subject')
                ->required()
                ->maxLength(190),
            Select::make('status')
                ->options([
                    'open' => 'Open',
                    'replied' => 'Replied',
                    'escalated' => 'Escalated',
                    'resolved' => 'Resolved',
                    'closed' => 'Closed',
                ])
                ->default('open')
                ->required(),
            Textarea::make('initial_message')
                ->label('Initial Message')
                ->rows(4)
                ->maxLength(3000)
                ->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('ticket_number')->label('Ticket #')->searchable()->sortable(),
                TextColumn::make('subject')->searchable()->limit(50),
                TextColumn::make('user.name')
                    ->label('Requester')
                    ->default(fn (SupportTicket $record): string => (string) ($record->requester_name ?: 'Guest'))
                    ->searchable(),
                TextColumn::make('messages_count')->counts('messages')->label('Messages'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'warning',
                        'in_progress' => 'primary',
                        'replied' => 'info',
                        'escalated' => 'danger',
                        'resolved' => 'success',
                        'closed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('assignee.name')->label('Assigned To')->placeholder('—'),
                TextColumn::make('lastReplier.name')->label('Last Replied By')->placeholder('—'),
                TextColumn::make('last_replied_at')->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'replied' => 'Replied',
                        'escalated' => 'Escalated',
                        'resolved' => 'Resolved',
                        'closed' => 'Closed',
                    ]),
            ])
            ->recordActions([
                Action::make('thread')
                    ->label('View Thread')
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->color('info')
                    ->modalHeading(fn (SupportTicket $record): string => 'Conversation: '.$record->ticket_number)
                    ->modalSubmitAction(false)
                    ->modalContent(function (SupportTicket $record): View {
                        $record->loadMissing(['user', 'messages.sender']);

                        return view('filament.modals.support-thread', [
                            'ticket' => $record,
                            'messages' => $record->messages,
                        ]);
                    }),
                Action::make('reply')
                    ->label('Reply')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->authorize(fn (SupportTicket $record): bool => auth()->user()?->can('reply', $record) ?? false)
                    ->form([
                        Textarea::make('body')
                            ->label('Reply Message')
                            ->required()
                            ->rows(4)
                            ->maxLength(3000),
                        Select::make('status')
                            ->label('Next Status')
                            ->required()
                            ->options([
                                'in_progress' => 'In Progress',
                                'replied' => 'Replied',
                                'resolved' => 'Resolved',
                                'closed' => 'Closed',
                            ])
                            ->default('replied'),
                    ])
                    ->action(function (SupportTicket $record, array $data): void {
                        app(AdminOperationsService::class)->replyToSupportTicket(
                            ticket: $record,
                            actor: auth()->user(),
                            body: (string) $data['body'],
                            status: (string) $data['status'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('escalate')
                    ->label('Escalate to Admin')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn (SupportTicket $record): bool => ! in_array($record->status, ['escalated', 'closed'], true))
                    ->authorize(fn (SupportTicket $record): bool => auth()->user()?->can('reply', $record) ?? false)
                    ->form([
                        Select::make('assign_to')
                            ->label('Assign Admin (Optional)')
                            ->options(fn (): array => User::query()
                                ->where('status', 'active')
                                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super-admin']))
                                ->pluck('name', 'id')
                                ->all())
                            ->nullable(),
                        Textarea::make('reason')
                            ->label('Escalation Reason')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (SupportTicket $record, array $data): void {
                        app(AdminOperationsService::class)->escalateSupportTicket(
                            ticket: $record,
                            actor: auth()->user(),
                            reason: (string) $data['reason'],
                            assignToAdminId: ! empty($data['assign_to']) ? (int) $data['assign_to'] : null,
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListSupportTickets::route('/'),
            'create' => CreateSupportTicket::route('/create'),
            'view' => ViewSupportTicket::route('/{record}'),
        ];
    }
}
