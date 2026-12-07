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
                ->label('View Conversation Thread')
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->color('info')
                ->modalHeading(fn (): string => 'Conversation: '.$this->record->ticket_number)
                ->modalSubmitAction(false)
                ->modalContent(function (): View {
                    /** @var SupportTicket $ticket */
                    $ticket = $this->record;
                    $ticket->loadMissing(['user', 'messages.sender']);

                    return view('filament.modals.support-thread', [
                        'ticket' => $ticket,
                        'messages' => $ticket->messages,
                    ]);
                }),
            Action::make('reply')
                ->label('Reply to Ticket')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->authorize(fn (): bool => auth()->user()?->can('reply', $this->record) ?? false)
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
                ->action(function (array $data): void {
                    /** @var SupportTicket $ticket */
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
                    Notification::make()->title('Reply sent to ticket.')->success()->send();
                }),
        ];
    }
}
