<?php

namespace App\Filament\Resources\AuthorResource\Pages;

use App\Filament\Resources\AuthorResource;
use App\Models\Author;
use App\Services\AuthorApplicationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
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
        ];
    }
}
