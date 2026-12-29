<?php

namespace App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages;

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use App\Models\PrintOrder;
use App\Services\AdminOperationsService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewAssignedPrintOrder extends ViewRecord
{
    protected static string $resource = AssignedPrintOrderResource::class;

    protected string $view = 'filament.print-partner.view-order';

    public string $status = 'received';

    public string $courier = '';

    public string $tracking_number = '';

    public string $tracking_notes = '';

    public function getTitle(): string
    {
        /** @var PrintOrder $record */
        $record = $this->getRecord();
        $orderNumber = (string) ($record->order?->order_number ?? ('#'.$record->id));

        return __('print_partner.detail.title', ['order' => $orderNumber]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var PrintOrder $order */
        $order = $this->getRecord();
        $order->loadMissing(['order', 'book']);

        $this->status = in_array($order->status, PrintOrder::PIPELINE_STATUSES, true) ? $order->status : 'received';
        $this->courier = (string) ($order->courier ?? '');
        $this->tracking_number = (string) ($order->tracking_number ?? '');
        $this->tracking_notes = (string) ($order->tracking_notes ?? '');
    }

    /**
     * @return array<string, string>
     */
    public function getAllowedStatusOptions(): array
    {
        /** @var PrintOrder $order */
        $order = $this->getRecord();
        $current = (string) ($order->status ?: 'received');
        $allowed = PrintOrder::PARTNER_ALLOWED_TRANSITIONS[$current] ?? [$current];

        $options = [];
        foreach ($allowed as $st) {
            $options[$st] = __('print_partner.statuses.'.$st);
        }

        return $options;
    }

    public function savePipeline(): void
    {
        /** @var PrintOrder $order */
        $order = $this->getRecord();
        abort_unless(auth()->user()?->can('updateStatus', $order) ?? false, 403);

        $allowed = PrintOrder::PARTNER_ALLOWED_TRANSITIONS[(string) $order->status] ?? [(string) $order->status];

        $validated = $this->validate([
            'status' => ['required', 'in:'.implode(',', $allowed)],
            'courier' => ['nullable', 'required_if:status,shipped', 'string', 'max:64'],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:100'],
            'tracking_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'courier.required_if' => __('print_partner.errors.courier_required_for_shipped'),
            'tracking_number.required_if' => __('print_partner.errors.tracking_required_for_shipped'),
        ]);

        app(AdminOperationsService::class)->updatePrintOrderStatus(
            printOrder: $order,
            actor: auth()->user(),
            status: (string) $validated['status'],
            trackingNumber: $validated['tracking_number'] !== '' ? $validated['tracking_number'] : null,
            courier: $validated['courier'] !== '' ? $validated['courier'] : null,
            trackingNotes: $validated['tracking_notes'] !== '' ? $validated['tracking_notes'] : null,
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        $order->refresh();

        Notification::make()
            ->title(__('print_partner.detail.updated_toast'))
            ->success()
            ->send();
    }
}
