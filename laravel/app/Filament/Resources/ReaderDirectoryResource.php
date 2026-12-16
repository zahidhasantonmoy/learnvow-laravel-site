<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReaderDirectoryResource\Pages\ListReaders;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * View-only User Directory for Admin + Super Admin.
 * Strictly read-only: NO create, edit, suspend, ban, role editing, or user data export.
 * Full User management & suspend/ban live in UserResource (/admin/users — Super Admin ONLY).
 */
class ReaderDirectoryResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'readers';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-identification';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.readers');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.reader_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.reader_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->label('Roles')->badge(),
                TextColumn::make('plan')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'trial' => 'success',
                        'pending-approval', 'expired' => 'warning',
                        'suspended', 'banned' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Joined')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(array_combine(User::ACCOUNT_STATUSES, array_map('ucfirst', User::ACCOUNT_STATUSES))),
                SelectFilter::make('plan')
                    ->options([
                        'free' => 'Free',
                        'pay_per_book' => 'Pay-per-book',
                        'premium' => 'Premium',
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListReaders::route('/'),
        ];
    }
}
