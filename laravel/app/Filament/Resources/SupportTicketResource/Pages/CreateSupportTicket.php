<?php

namespace App\Filament\Resources\SupportTicketResource\Pages;

use App\Filament\Resources\SupportTicketResource;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreateSupportTicket extends CreateRecord
{
    protected static string $resource = SupportTicketResource::class;

    private string $initialBody = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->initialBody = trim((string) ($data['initial_message'] ?? ''));
        unset($data['initial_message']);

        if (! empty($data['user_id'])) {
            $user = User::query()->find($data['user_id']);
            if ($user !== null) {
                $data['requester_name'] = $data['requester_name'] ?: $user->name;
                $data['requester_email'] = $data['requester_email'] ?: ($user->email ?: $user->phone);
            }
        }

        $data['status'] = $data['status'] ?? 'open';
        $data['last_replied_by'] = auth()->id();
        $data['last_replied_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->initialBody !== '') {
            SupportMessage::query()->create([
                'support_ticket_id' => $this->record->id,
                'sender_id' => auth()->id(),
                'sender_role' => auth()->user()?->isSuperAdmin() ? 'super-admin' : (auth()->user()?->hasRole('admin') ? 'admin' : 'support'),
                'body' => $this->initialBody,
            ]);
        }

        app(AdminOperationsService::class)->recordAudit(
            action: 'support_ticket.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: [
                'ticket_number' => $this->record->ticket_number,
                'subject' => $this->record->subject,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
