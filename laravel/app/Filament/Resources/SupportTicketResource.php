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
use Filament\Actions\ActionGroup;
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
                ->label(__('support.tickets.form.reader_account'))
                ->relationship('user', 'name')
                ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->email ? "{$record->name} ({$record->email})" : $record->name)
                ->searchable(['name', 'email'])
                ->preload(false)
                ->nullable(),
            TextInput::make('requester_name')
                ->label(__('support.tickets.form.requester_name'))
                ->required()
                ->maxLength(120),
            TextInput::make('requester_email')
                ->label(__('support.tickets.form.requester_contact'))
                ->maxLength(191),
            TextInput::make('subject')
                ->label(__('support.tickets.form.subject'))
                ->required()
                ->maxLength(190),
            Select::make('status')
                ->label(__('support.tickets.form.status'))
                ->options([
                    'open' => __('support.tickets.statuses.open'),
                    'in_progress' => __('support.tickets.statuses.in_progress'),
                    'replied' => __('support.tickets.statuses.replied'),
                    'escalated' => __('support.tickets.statuses.escalated'),
                    'resolved' => __('support.tickets.statuses.resolved'),
                    'closed' => __('support.tickets.statuses.closed'),
                ])
                ->default('open')
                ->required(),
            Textarea::make('initial_message')
                ->label(__('support.tickets.form.initial_message'))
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
                TextColumn::make('ticket_number')
                    ->label(__('support.tickets.ticket_number'))
                    ->fontFamily('mono')
                    ->description(fn (SupportTicket $record): string => (string) $record->subject)
                    ->searchable(['ticket_number', 'subject'])
                    ->sortable(),
                TextColumn::make('subject')
                    ->label(__('support.tickets.subject'))
                    ->searchable()
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label(__('support.tickets.requester'))
                    ->default(fn (SupportTicket $record): string => (string) ($record->requester_name ?: __('support.tickets.guest')))
                    ->searchable(),
                TextColumn::make('messages_count')
                    ->counts('messages')
                    ->label(__('support.tickets.messages'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state))
                    ->toggleable(isToggledHiddenByDefault: true),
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
                TextColumn::make('assignee.name')
                    ->label(__('support.tickets.assigned_to'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lastReplier.name')
                    ->label(__('support.tickets.last_replied_by'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_replied_at')
                    ->label(__('support.tickets.last_replied_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                ActionGroup::make([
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
                        ->label(__('support.tickets.escalate'))
                        ->icon('heroicon-o-exclamation-triangle')
                        ->color('danger')
                        ->visible(fn (SupportTicket $record): bool => ! in_array($record->status, ['escalated', 'closed'], true))
                        ->authorize(fn (SupportTicket $record): bool => auth()->user()?->can('reply', $record) ?? false)
                        ->form([
                            Select::make('assign_to')
                                ->label(__('support.tickets.assign_admin'))
                                ->options(fn (): array => User::query()
                                    ->where('status', 'active')
                                    ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super-admin']))
                                    ->pluck('name', 'id')
                                    ->all())
                                ->nullable(),
                            Textarea::make('reason')
                                ->label(__('support.tickets.escalation_reason'))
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
                ])->tooltip(__('admin.common.actions')),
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
            'index' => ListSupportTickets::route('/'),
            'create' => CreateSupportTicket::route('/create'),
            'view' => ViewSupportTicket::route('/{record}'),
        ];
    }
}
