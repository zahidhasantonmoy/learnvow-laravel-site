<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReportResource\Pages\ListReports;
use App\Models\Book;
use App\Models\Report;
use App\Models\Review;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static string | UnitEnum | null $navigationGroup = 'Support & Moderation';

    protected static ?string $navigationLabel = 'Reports & 48h Takedown';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Report::class) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Report::query()->whereIn('status', ['open', 'in_review'])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdue = Report::query()
            ->whereIn('status', ['open', 'in_review'])
            ->where('sla_due_at', '<', now())
            ->exists();

        return $overdue ? 'danger' : 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('reportable'))
            ->defaultSort('sla_due_at', 'asc')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('reportable_type')
                    ->label('Target')
                    ->formatStateUsing(function (string $state, Report $record): string {
                        $short = class_basename($state);
                        if ($record->reportable instanceof Book) {
                            return "Book: {$record->reportable->title}";
                        }
                        if ($record->reportable instanceof Review) {
                            return "Review #{$record->reportable->id}";
                        }

                        return "{$short} #{$record->reportable_id}";
                    }),
                TextColumn::make('reason')->badge()->color('danger'),
                TextColumn::make('details')->limit(60)->wrap(),
                TextColumn::make('sla_due_at')
                    ->label('48h SLA Status')
                    ->badge()
                    ->formatStateUsing(function ($state, Report $record): string {
                        if ($record->reviewed_at !== null) {
                            return $record->reviewed_at->lte($record->sla_due_at)
                                ? 'Met 48h SLA'
                                : 'Breached SLA';
                        }

                        if ($record->sla_due_at->isPast()) {
                            return 'OVERDUE ('.$record->sla_due_at->diffForHumans().')';
                        }

                        $hoursLeft = max(0, (int) now()->diffInHours($record->sla_due_at, false));

                        return "{$hoursLeft}h remaining";
                    })
                    ->color(function (Report $record): string {
                        if ($record->reviewed_at !== null) {
                            return $record->reviewed_at->lte($record->sla_due_at) ? 'success' : 'danger';
                        }

                        if ($record->sla_due_at->isPast()) {
                            return 'danger';
                        }

                        return now()->diffInHours($record->sla_due_at, false) <= 12 ? 'warning' : 'info';
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open', 'in_review' => 'warning',
                        'action_taken' => 'danger',
                        'resolved' => 'success',
                        'dismissed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('reviewer.name')->label('Reviewed By')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_review' => 'In Review',
                        'action_taken' => 'Action Taken',
                        'resolved' => 'Resolved',
                        'dismissed' => 'Dismissed',
                    ]),
                Filter::make('overdue_sla')
                    ->label('Overdue 48h SLA')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereIn('status', ['open', 'in_review'])
                        ->where('sla_due_at', '<', now())),
            ])
            ->recordActions([
                Action::make('hide_book')
                    ->label('Hide Book')
                    ->color('danger')
                    ->visible(fn (Report $record): bool => $record->reportable instanceof Book && $record->reportable->status !== 'taken_down')
                    ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                    ->form([
                        Textarea::make('notes')
                            ->label('Takedown / Moderation Note')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Report $record, array $data): void {
                        app(AdminOperationsService::class)->handleReport(
                            report: $record,
                            actor: auth()->user(),
                            action: 'hide_book',
                            notes: (string) $data['notes'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('unhide_book')
                    ->label('Unhide Book')
                    ->color('success')
                    ->visible(fn (Report $record): bool => $record->reportable instanceof Book && $record->reportable->status === 'taken_down')
                    ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                    ->form([
                        Textarea::make('notes')
                            ->label('Restore Note')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Report $record, array $data): void {
                        app(AdminOperationsService::class)->handleReport(
                            report: $record,
                            actor: auth()->user(),
                            action: 'unhide_book',
                            notes: (string) $data['notes'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('hide_review')
                    ->label('Hide Review')
                    ->color('warning')
                    ->visible(fn (Report $record): bool => $record->reportable instanceof Review && $record->reportable->status !== 'hidden')
                    ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                    ->form([
                        Textarea::make('notes')
                            ->label('Moderation Note')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Report $record, array $data): void {
                        app(AdminOperationsService::class)->handleReport(
                            report: $record,
                            actor: auth()->user(),
                            action: 'hide_review',
                            notes: (string) $data['notes'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('resolve')
                    ->label('Resolve')
                    ->color('success')
                    ->visible(fn (Report $record): bool => in_array($record->status, ['open', 'in_review'], true))
                    ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                    ->form([
                        Textarea::make('notes')->label('Resolution Note')->required()->maxLength(1000),
                    ])
                    ->action(function (Report $record, array $data): void {
                        app(AdminOperationsService::class)->handleReport(
                            report: $record,
                            actor: auth()->user(),
                            action: 'resolve',
                            notes: (string) $data['notes'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->color('gray')
                    ->visible(fn (Report $record): bool => in_array($record->status, ['open', 'in_review'], true))
                    ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                    ->form([
                        Textarea::make('notes')->label('Dismissal Reason')->required()->maxLength(1000),
                    ])
                    ->action(function (Report $record, array $data): void {
                        app(AdminOperationsService::class)->handleReport(
                            report: $record,
                            actor: auth()->user(),
                            action: 'dismiss',
                            notes: (string) $data['notes'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }
}
