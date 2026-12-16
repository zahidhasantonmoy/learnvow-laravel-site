<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupportTicketResource\Pages\CreateSupportTicket;
use App\Filament\Resources\SupportTicketResource\Pages\ListSupportTickets;
use App\Filament\Resources\SupportTicketResource\Pages\ViewSupportTicket;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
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

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.tickets');
    }

    public static function getModelLabel(): string
    {
        return __('support.tickets.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support.tickets.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', SupportTicket::class) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = SupportTicket::query()->whereIn('status', ['open', 'escalated'])->count();

        return $open > 0 ? BnNumeral::convert($open) : null;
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
                TextColumn::make('ticket_number')->label(__('support.tickets.ticket_number'))->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('subject')->label(__('support.tickets.subject'))->searchable()->limit(50),
                TextColumn::make('user.name')
                    ->label(__('support.tickets.requester'))
                    ->default(fn (SupportTicket $record): string => (string) ($record->requester_name ?: 'Guest'))
                    ->searchable(),
                TextColumn::make('messages_count')
                    ->counts('messages')
                    ->label(__('support.tickets.messages'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state)),
                TextColumn::make('status')
                    ->label(__('support.tickets.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('support.tickets.statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'warning',
                        'in_progress' => 'primary',
                        'replied' => 'info',
                        'escalated' => 'danger',
                        'resolved' => 'success',
                        'closed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('assignee.name')->label(__('support.tickets.assigned_to'))->placeholder('—'),
                TextColumn::make('lastReplier.name')->label(__('support.tickets.last_replied_by'))->placeholder('—'),
                TextColumn::make('last_replied_at')->label(__('support.tickets.last_replied_at'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('support.tickets.status'))
                    ->options([
                        'open' => __('support.tickets.statuses.open'),
                        'in_progress' => __('support.tickets.statuses.in_progress'),
                        'replied' => __('support.tickets.statuses.replied'),
                        'escalated' => __('support.tickets.statuses.escalated'),
                        'resolved' => __('support.tickets.statuses.resolved'),
                        'closed' => __('support.tickets.statuses.closed'),
                    ]),
            ])
            ->recordActions([
                Action::make('thread')
                    ->label(__('support.tickets.view_thread'))
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->color('info')
                    ->modalHeading(fn (SupportTicket $record): string => __('support.thread.ticket_label').': '.$record->ticket_number)
                    ->modalSubmitAction(false)
                    ->modalContent(function (SupportTicket $record): View {
                        $record->loadMissing(['user', 'messages.sender']);

                        return view('filament.modals.support-thread', [
                            'ticket' => $record,
                            'messages' => $record->messages,
                        ]);
                    }),
                Action::make('reply')
                    ->label(__('support.tickets.reply'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->authorize(fn (SupportTicket $record): bool => auth()->user()?->can('reply', $record) ?? false)
                    ->form([
                        Textarea::make('body')
                            ->label(__('support.tickets.reply_message'))
                            ->required()
                            ->rows(4)
                            ->maxLength(3000),
                        Select::make('status')
                            ->label(__('support.tickets.next_status'))
                            ->required()
                            ->options([
                                'in_progress' => __('support.tickets.statuses.in_progress'),
                                'replied' => __('support.tickets.statuses.replied'),
                                'resolved' => __('support.tickets.statuses.resolved'),
                                'closed' => __('support.tickets.statuses.closed'),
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
