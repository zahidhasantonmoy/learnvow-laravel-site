<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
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
                TextColumn::make('actor.name')->label('Actor')->searchable()->placeholder('System'),
                TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'approved'), str_contains($state, 'activated'), str_contains($state, 'paid') => 'success',
                        str_contains($state, 'rejected'), str_contains($state, 'banned'), str_contains($state, 'refunded'), str_contains($state, 'hidden') => 'danger',
                        str_contains($state, 'settings'), str_contains($state, 'exported'), str_contains($state, 'role') => 'warning',
                        default => 'info',
                    })
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('Target')
                    ->formatStateUsing(fn (?string $state, AuditLog $record): string => $state
                        ? class_basename($state).' #'.$record->subject_id
                        : '—'),
                TextColumn::make('after')
                    ->label('Changes')
                    ->formatStateUsing(fn (mixed $state): string => is_array($state)
                        ? \Illuminate\Support\Str::limit(json_encode($state, JSON_UNESCAPED_UNICODE) ?: '', 100)
                        : (string) $state)
                    ->wrap(),
                TextColumn::make('ip_address')->label('IP')->placeholder('—'),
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
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
