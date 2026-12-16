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

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.escalations';

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.escalations');
    }

    public function getTitle(): string
    {
        return __('support.escalations.title');
    }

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
            'resolvedCount' => SupportTicket::query()->where('status', 'resolved')->count(),
        ];
    }
}
