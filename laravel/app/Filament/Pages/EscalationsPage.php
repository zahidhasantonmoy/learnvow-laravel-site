<?php

namespace App\Filament\Pages;

use App\Models\SupportTicket;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class EscalationsPage extends Page
{
    protected static ?string $slug = 'escalations';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string | UnitEnum | null $navigationGroup = 'Support & Moderation';

    protected static ?string $navigationLabel = 'Escalations';

    protected static ?string $title = 'Escalated Support Tickets';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.escalations';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', SupportTicket::class) ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tickets = SupportTicket::query()
            ->where('status', 'escalated')
            ->with(['user:id,name,email', 'assignee:id,name,email', 'lastReplier:id,name'])
            ->withCount('messages')
            ->latest('updated_at')
            ->get();

        return [
            'tickets' => $tickets,
        ];
    }
}
