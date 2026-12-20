<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use App\Models\AuditLog;
use App\Support\BnNumeral;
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

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.audit_logs');
    }

    public static function getModelLabel(): string
    {
        return __('admin.audit.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.audit.plural');
    }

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
                TextColumn::make('id')
                    ->label('#')
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert($state))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.audit.timestamp'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label(__('admin.audit.actor'))
                    ->description(fn (AuditLog $record): ?string => $record->actor?->email
                        ?: ($record->actor_id ? "User #{$record->actor_id}" : null))
                    ->searchable(['actor.name', 'actor.email'])
                    ->placeholder(__('admin.audit.system')),
                TextColumn::make('action')
                    ->label(__('admin.audit.action'))
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'approved'), str_contains($state, 'activated'), str_contains($state, 'paid') => 'success',
                        str_contains($state, 'rejected'), str_contains($state, 'banned'), str_contains($state, 'refunded'), str_contains($state, 'hidden'), str_contains($state, 'failed'), str_contains($state, 'lockout'), str_contains($state, 'deleted') => 'danger',
                        str_contains($state, 'settings'), str_contains($state, 'exported'), str_contains($state, 'role'), str_contains($state, 'maintenance') => 'warning',
                        default => 'info',
                    })
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label(__('admin.audit.target'))
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => $state
                        ? class_basename($state).' #'.BnNumeral::convert((string) $record->subject_id)
                        : '—'),
                TextColumn::make('after')
                    ->label(__('admin.audit.before').' → '.__('admin.audit.after'))
                    ->getStateUsing(fn (AuditLog $record): string => static::formatDiffSummary($record))
                    ->limit(95)
                    ->wrap(),
                TextColumn::make('ip_address')
                    ->label(__('admin.audit.ip_address'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('inspect')
                    ->label(__('admin.audit.view_diff'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (AuditLog $record): string => __('admin.audit.modal_heading', [
                        'id' => BnNumeral::convert($record->id),
                        'action' => $record->action,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin.common.close'))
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

        $beforeLabel = e(__('admin.audit.before'));
        $afterLabel = e(__('admin.audit.after'));
        $actorHeading = e(__('admin.audit.actor'));
        $ipHeading = e(__('admin.audit.ip_address'));

        return new HtmlString(
            '<div class="lv-page" style="gap:0.875rem;font-size:0.875rem;">'
            .'<div class="lv-card lv-card--compact" style="background:var(--lv-canvas);">'
            .'<div><strong>'.$actorHeading.':</strong> '.$actorLabel.'</div>'
            .'<div style="margin-top:0.25rem;"><strong>'.$beforeLabel.' → '.$afterLabel.':</strong> <code class="lv-mono" style="font-size:0.75rem;">'.$diff.'</code></div>'
            .'<div style="margin-top:0.25rem;"><strong>'.$ipHeading.':</strong> <span class="lv-mono" style="font-size:0.75rem;">'.$ip.'</span> · <span class="lv-xs" style="margin:0;">'.$ua.'</span></div>'
            .'</div>'
            .'<div class="lv-grid-2">'
            .'<div class="lv-card lv-card--compact"><p class="lv-kpi-label">'.$beforeLabel.'</p><pre class="lv-pre lv-mono">'.$beforeJson.'</pre></div>'
            .'<div class="lv-card lv-card--compact"><p class="lv-kpi-label lv-accent">'.$afterLabel.'</p><pre class="lv-pre lv-mono">'.$afterJson.'</pre></div>'
            .'</div></div>'
        );
    }

    private static function formatDateTime($date): string
    {
        $monthsBn = [
            1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
            5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
            9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
        ];

        if (app()->getLocale() === 'bn') {
            return BnNumeral::convert($date->format('d')).' '.$monthsBn[(int) $date->format('n')].' '.BnNumeral::convert($date->format('Y, H:i'));
        }

        return $date->format('d M Y, H:i');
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
