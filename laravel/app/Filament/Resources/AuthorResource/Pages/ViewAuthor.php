<?php

namespace App\Filament\Resources\AuthorResource\Pages;

use App\Filament\Resources\AuthorResource;
use App\Models\Author;
use App\Services\AdminOperationsService;
use App\Services\AuthorApplicationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Filament\Resources\Pages\ViewRecord;

class ViewAuthor extends ViewRecord
{
    protected static string $resource = AuthorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Approve Application')
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof Author && $this->record->status === 'pending')
                ->authorize(fn (): bool => auth()->user()?->can('approve', $this->record) ?? false)
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var Author $author */
                    $author = $this->record;
                    app(AuthorApplicationService::class)->approve(
                        author: $author,
                        approver: auth()->user(),
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );
                    $this->refreshFormData(['status', 'approved_at', 'approved_by']);
                }),
            Action::make('reject')
                ->label('Reject Application')
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof Author && $this->record->status === 'pending')
                ->authorize(fn (): bool => auth()->user()?->can('approve', $this->record) ?? false)
                ->form([
                    Textarea::make('reason')
                        ->label('Rejection Reason')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    /** @var Author $author */
                    $author = $this->record;
                    app(AuthorApplicationService::class)->reject(
                        author: $author,
                        reviewer: auth()->user(),
                        reason: (string) $data['reason'],
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );
                    $this->refreshFormData(['status', 'rejection_reason']);
                }),
            Action::make('update_share_pct')
                ->label('Update Share %')
                ->icon('heroicon-o-percent-badge')
                ->color('warning')
                ->visible(fn (): bool => auth()->user() !== null && Gate::forUser(auth()->user())->allows('settings.manage'))
                ->authorize(fn (): bool => auth()->user() !== null && Gate::forUser(auth()->user())->allows('settings.manage'))
                ->fillForm(fn (): array => [
                    'revenue_share_pct' => (int) ($this->record?->revenue_share_pct ?? 80),
                ])
                ->form([
                    TextInput::make('revenue_share_pct')
                        ->label('Author Revenue Share % (1–100)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(100)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Author $author */
                    $author = $this->record;
                    $before = ['revenue_share_pct' => $author->revenue_share_pct];
                    $newPct = max(1, min(100, (int) $data['revenue_share_pct']));
                    $author->update(['revenue_share_pct' => $newPct]);

                    app(AdminOperationsService::class)->recordAudit(
                        action: 'author.share_updated',
                        subject: $author,
                        actor: auth()->user(),
                        before: $before,
                        after: ['revenue_share_pct' => $newPct],
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );

                    $this->refreshFormData(['revenue_share_pct']);
                    Notification::make()->title("Author share updated to {$newPct}%.")->success()->send();
                }),
        ];
    }
}
