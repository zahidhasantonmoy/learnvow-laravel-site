<?php

namespace App\Filament\Resources\SupportTicketResource\Pages;

use App\Filament\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\AdminOperationsService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\View\View;

class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('thread')
                ->label(__('support.tickets.view_thread_full'))
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->color('info')
                ->modalHeading(fn (): string => __('support.tickets.conversation_heading', ['ticket' => $this->record->ticket_number]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('admin.common.close'))
                ->modalContent(function (): View {
                    $ticket = $this->record;
                    $ticket->loadMissing(['user', 'messages.sender']);

                    return view('filament.modals.support-thread', [
                        'ticket' => $ticket,
                        'messages' => $ticket->messages,
                    ]);
                }),
            Action::make('reply')
                ->label(__('support.tickets.reply_to_ticket'))
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->authorize(fn (): bool => auth()->user()?->can('reply', $this->record) ?? false)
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
                ->action(function (array $data): void {
                    $ticket = $this->record;
                    app(AdminOperationsService::class)->replySupportTicket(
                        ticket: $ticket,
                        responder: auth()->user(),
                        body: (string) $data['body'],
                        status: (string) $data['status'],
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );
                    $this->refreshFormData(['status', 'assigned_to', 'last_replied_by', 'last_replied_at']);
                    Notification::make()->title(__('support.tickets.reply_sent_toast'))->success()->send();
                }),
        ];
    }
}
