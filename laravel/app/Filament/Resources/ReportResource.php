<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReportResource\Pages\ListReports;
use App\Models\Book;
use App\Models\Report;
use App\Models\Review;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.reports');
    }

    public static function getModelLabel(): string
    {
        return __('support.reports.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support.reports.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Report::class) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Report::query()->whereIn('status', ['open', 'in_review'])->count();

        return $open > 0 ? BnNumeral::convert($open) : null;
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
                TextColumn::make('id')
                    ->label('#')
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((string) $state))
                    ->sortable(),
                TextColumn::make('reportable_type')
                    ->label(__('support.reports.target'))
                    ->formatStateUsing(function (string $state, Report $record): string {
                        $short = class_basename($state);
                        if ($record->reportable instanceof Book) {
                            return __('support.reports.target_book', ['title' => $record->reportable->title]);
                        }
                        if ($record->reportable instanceof Review) {
                            return __('support.reports.target_review', ['id' => BnNumeral::convert((string) $record->reportable->id)]);
                        }

                        return "{$short} #".BnNumeral::convert((string) $record->reportable_id);
                    })
                    ->description(fn (Report $record): ?string => $record->details ? \Illuminate\Support\Str::limit((string) $record->details, 70) : null)
                    ->wrap(),
                TextColumn::make('reason')
                    ->label(__('support.reports.reason'))
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(function (string $state): string {
                        $key = strtolower($state);
                        $translated = __('support.reports.reasons.'.$key);

                        return $translated === 'support.reports.reasons.'.$key ? ucfirst($state) : $translated;
                    }),
                TextColumn::make('details')
                    ->label(__('support.reports.details'))
                    ->limit(60)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sla_due_at')
                    ->label(__('support.reports.sla_status'))
                    ->badge()
                    ->formatStateUsing(function ($state, Report $record): string {
                        if ($record->reviewed_at !== null) {
                            return $record->reviewed_at->lte($record->sla_due_at)
                                ? __('support.reports.met_sla')
                                : __('support.reports.breached_sla');
                        }

                        if ($record->sla_due_at->isPast()) {
                            return __('support.reports.overdue').' ('.BnNumeral::convert($record->sla_due_at->diffForHumans()).')';
                        }

                        $hoursLeft = max(0, (int) now()->diffInHours($record->sla_due_at, false));

                        return __('support.reports.hours_left', ['hours' => BnNumeral::convert($hoursLeft)]);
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
                    ->label(__('support.reports.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('support.reports.statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'open', 'in_review' => 'warning',
                        'action_taken' => 'danger',
                        'resolved' => 'success',
                        'dismissed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('reviewer.name')
                    ->label(__('support.reports.reviewed_by'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('support.reports.status'))
                    ->options([
                        'open' => __('support.reports.statuses.open'),
                        'in_review' => __('support.reports.statuses.in_review'),
                        'action_taken' => __('support.reports.statuses.action_taken'),
                        'resolved' => __('support.reports.statuses.resolved'),
                        'dismissed' => __('support.reports.statuses.dismissed'),
                    ]),
                Filter::make('overdue_sla')
                    ->label(__('support.reports.overdue_filter'))
                    ->query(fn (Builder $query): Builder => $query
                        ->whereIn('status', ['open', 'in_review'])
                        ->where('sla_due_at', '<', now())),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('hide_book')
                        ->label(__('support.reports.actions.hide_book'))
                        ->color('danger')
                        ->visible(fn (Report $record): bool => $record->reportable instanceof Book && $record->reportable->status !== 'taken_down')
                        ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                        ->form([
                            Textarea::make('notes')
                                ->label(__('support.reports.actions.hide_book_note'))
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
                        ->label(__('support.reports.actions.unhide_book'))
                        ->color('success')
                        ->visible(fn (Report $record): bool => $record->reportable instanceof Book && $record->reportable->status === 'taken_down')
                        ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                        ->form([
                            Textarea::make('notes')
                                ->label(__('support.reports.actions.unhide_book_note'))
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
                        ->label(__('support.reports.actions.hide_review'))
                        ->color('warning')
                        ->visible(fn (Report $record): bool => $record->reportable instanceof Review && $record->reportable->status !== 'hidden')
                        ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                        ->form([
                            Textarea::make('notes')
                                ->label(__('support.reports.actions.moderation_note'))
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
                        ->label(__('support.reports.actions.resolve'))
                        ->color('success')
                        ->visible(fn (Report $record): bool => in_array($record->status, ['open', 'in_review'], true))
                        ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                        ->form([
                            Textarea::make('notes')->label(__('support.reports.actions.resolve_note'))->required()->maxLength(1000),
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
                        ->label(__('support.reports.actions.dismiss'))
                        ->color('gray')
                        ->visible(fn (Report $record): bool => in_array($record->status, ['open', 'in_review'], true))
                        ->authorize(fn (Report $record): bool => auth()->user()?->can('review', $record) ?? false)
                        ->form([
                            Textarea::make('notes')->label(__('support.reports.actions.dismiss_note'))->required()->maxLength(1000),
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
                ])->tooltip(__('admin.common.actions')),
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
