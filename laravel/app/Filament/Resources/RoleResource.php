<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages\CreateRole;
use App\Filament\Resources\RoleResource\Pages\EditRole;
use App\Filament\Resources\RoleResource\Pages\ListRoles;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.roles');
    }

    public static function getModelLabel(): string
    {
        return __('admin.roles.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.roles.plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('admin.roles.role_name'))
                ->required()
                ->maxLength(64)
                ->unique(ignoreRecord: true)
                ->disabled(fn (?Role $record): bool => $record !== null && in_array($record->name, config('learnvow.roles', []), true)),
            CheckboxList::make('permissions')
                ->label(__('admin.roles.permissions'))
                ->relationship('permissions', 'name')
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.roles.role_name'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'super-admin' ? 'info' : 'primary')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('core_lock')
                    ->label(__('admin.common.status'))
                    ->badge()
                    ->getStateUsing(fn (Role $record): string => in_array($record->name, config('learnvow.roles', []), true)
                        ? __('admin.roles.core_lock')
                        : __('admin.roles.custom_role'))
                    ->color(fn (Role $record): string => in_array($record->name, config('learnvow.roles', []), true) ? 'info' : 'gray')
                    ->tooltip(fn (Role $record): ?string => in_array($record->name, config('learnvow.roles', []), true)
                        ? __('admin.roles.core_lock_tooltip')
                        : null),
                TextColumn::make('permissions_count')
                    ->counts('permissions')
                    ->label(__('admin.roles.permissions_count'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state)),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->label(__('admin.roles.users_count'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Role $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->after(function (Role $record): void {
                        app()[PermissionRegistrar::class]->forgetCachedPermissions();
                        app(AdminOperationsService::class)->recordAudit(
                            action: 'role.deleted',
                            subject: $record,
                            actor: auth()->user(),
                            before: ['name' => $record->name],
                            after: ['deleted' => true],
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
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
