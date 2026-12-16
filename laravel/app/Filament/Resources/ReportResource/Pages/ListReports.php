<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Filament\Resources\ReportResource;
use App\Filament\Widgets\ReportSlaStatsWidget;
use App\Models\Book;
use App\Services\AdminOperationsService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            ReportSlaStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('direct_book_visibility')
                ->label('Direct Hide / Unhide Book')
                ->icon('heroicon-o-eye-slash')
                ->color('danger')
                ->visible(fn (): bool => auth()->user()?->hasAnyRole(['admin', 'super-admin']) ?? false)
                ->authorize(fn (): bool => auth()->user()?->hasAnyRole(['admin', 'super-admin']) ?? false)
                ->form([
                    Select::make('book_id')
                        ->label('Select Book')
                        ->options(fn (): array => Book::query()
                            ->whereIn('status', ['published', 'taken_down'])
                            ->orderBy('title')
                            ->limit(200)
                            ->get(['id', 'title', 'status'])
                            ->mapWithKeys(fn (Book $b): array => [$b->id => "{$b->title} ({$b->status})"])
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('action')
                        ->label('Moderation Action')
                        ->options([
                            'hide' => 'Hide / Takedown Book (status → taken_down)',
                            'unhide' => 'Restore / Unhide Book (status → published)',
                        ])
                        ->required(),
                    Textarea::make('reason')
                        ->label('Moderation Reason')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $book = Book::query()->findOrFail((int) $data['book_id']);
                    $hide = $data['action'] === 'hide';

                    app(AdminOperationsService::class)->toggleBookVisibility(
                        book: $book,
                        actor: auth()->user(),
                        hide: $hide,
                        reason: (string) $data['reason'],
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );

                    Notification::make()
                        ->title($hide ? "Book \"{$book->title}\" hidden (taken_down)." : "Book \"{$book->title}\" restored (published).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
