<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit-logs';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | UnitEnum | null $navigationGroup = 'Access Control';

    protected static ?string $navigationLabel = 'Audit Logs';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', AuditLog::class) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->description(fn (AuditLog $record): ?string => $record->actor?->email
                        ?: ($record->actor_id ? "User #{$record->actor_id}" : null))
                    ->searchable(['actor.name', 'actor.email'])
                    ->placeholder('System'),
                TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'approved'), str_contains($state, 'activated'), str_contains($state, 'paid') => 'success',
                        str_contains($state, 'rejected'), str_contains($state, 'banned'), str_contains($state, 'refunded'), str_contains($state, 'hidden'), str_contains($state, 'failed'), str_contains($state, 'lockout'), str_contains($state, 'deleted') => 'danger',
                        str_contains($state, 'settings'), str_contains($state, 'exported'), str_contains($state, 'role'), str_contains($state, 'maintenance') => 'warning',
                        default => 'info',
                    })
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('Target')
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => $state
                        ? class_basename($state).' #'.$record->subject_id
                        : '—'),
                TextColumn::make('after')
                    ->label('Changes (Before → After)')
                    ->formatStateUsing(fn (mixed $state, AuditLog $record): string => static::formatDiffSummary($record))
                    ->wrap(),
                TextColumn::make('ip_address')->label('IP')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('inspect')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (AuditLog $record): string => "Audit Log #{$record->id} — {$record->action}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (AuditLog $record): HtmlString => static::renderDetailHtml($record)),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->options(fn (): array => AuditLog::query()
                        ->select('action')
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action', 'action')
                        ->all()),
            ]);
    }

    /**
     * Format concise before -> after diff lines for the table column (SUPER-005 / SUPER-008).
     */
    public static function formatDiffSummary(AuditLog $record): string
    {
        $before = is_array($record->before) ? $record->before : [];
        $after = is_array($record->after) ? $record->after : [];

        if ($before === [] && $after === []) {
            return '—';
        }

        $keys = array_values(array_unique(array_merge(array_keys($before), array_keys($after))));
        $parts = [];

        foreach ($keys as $key) {
            $hasBefore = array_key_exists($key, $before);
            $hasAfter = array_key_exists($key, $after);
            $bVal = $hasBefore ? static::stringifyValue($before[$key]) : null;
            $aVal = $hasAfter ? static::stringifyValue($after[$key]) : null;

            if ($hasBefore && $hasAfter && $bVal !== $aVal) {
                $parts[] = "{$key}: {$bVal} → {$aVal}";
            } elseif (! $hasBefore && $hasAfter) {
                $parts[] = "{$key}: {$aVal}";
            } elseif ($hasBefore && ! $hasAfter) {
                $parts[] = "{$key}: {$bVal} → (removed)";
            }
        }

        if ($parts === []) {
            foreach ($after as $k => $v) {
                $parts[] = "{$k}: ".static::stringifyValue($v);
            }
        }

        return Str::limit(implode(' | ', $parts), 180);
    }

    private static function stringifyValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '[]';
        }

        return (string) $value;
    }

    public static function renderDetailHtml(AuditLog $record): HtmlString
    {
        $actorLabel = $record->actor
            ? e($record->actor->name).' ('.e((string) ($record->actor->email ?: '#'.$record->actor->id)).')'
            : 'System';
        $beforeJson = e(json_encode($record->before ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}');
        $afterJson = e(json_encode($record->after ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}');
        $diff = e(static::formatDiffSummary($record));
        $ip = e((string) ($record->ip_address ?: '—'));
        $ua = e((string) ($record->user_agent ?: '—'));

        return new HtmlString(
            '<div class="space-y-4 text-sm">'
            .'<div><strong>Actor:</strong> '.$actorLabel.'</div>'
            .'<div><strong>Summary:</strong> <code>'.$diff.'</code></div>'
            .'<div><strong>IP / User Agent:</strong> '.$ip.' · <span class="text-xs opacity-75">'.$ua.'</span></div>'
            .'<div class="grid grid-cols-1 gap-3 md:grid-cols-2">'
            .'<div><p class="font-semibold mb-1">Before</p><pre class="overflow-auto rounded-lg bg-gray-100 p-3 text-xs dark:bg-gray-800">'.$beforeJson.'</pre></div>'
            .'<div><p class="font-semibold mb-1">After</p><pre class="overflow-auto rounded-lg bg-gray-100 p-3 text-xs dark:bg-gray-800">'.$afterJson.'</pre></div>'
            .'</div></div>'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
