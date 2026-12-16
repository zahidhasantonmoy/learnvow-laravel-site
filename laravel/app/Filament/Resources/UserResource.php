<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.users');
    }

    public static function getModelLabel(): string
    {
        return __('admin.users.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.plural');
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
                ->required()
                ->maxLength(120),
            TextInput::make('email')
                ->email()
                ->maxLength(191)
                ->autocomplete('off')
                ->unique(ignoreRecord: true),
            TextInput::make('phone')
                ->tel()
                ->maxLength(24)
                ->unique(ignoreRecord: true),
            TextInput::make('password')
                ->password()
                ->autocomplete('new-password')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->minLength(8)
                ->maxLength(128),
            Select::make('status')
                ->required()
                ->options(array_combine(User::ACCOUNT_STATUSES, array_map('ucfirst', User::ACCOUNT_STATUSES)))
                ->default('active')
                ->disabled(fn (?User $record): bool => $record?->isSuperAdmin() ?? false),
            Select::make('plan')
                ->required()
                ->options([
                    'free' => 'Free',
                    'pay_per_book' => 'Pay-per-book',
                    'premium' => 'Premium',
                ])
                ->default('free'),
            Select::make('locale')
                ->required()
                ->options([
                    'en' => 'English',
                    'bn' => 'বাংলা',
                ])
                ->default('en'),
            CheckboxList::make('role_names')
                ->label('Roles (exactly 1 Super Admin allowed)')
                ->options(function (?User $record): array {
                    $query = Role::query()->where('name', '!=', 'guest');

                    // Enforce single Super Admin invariant in the role management UI.
                    if ($record === null || ! $record->isSuperAdmin()) {
                        $query->where('name', '!=', 'super-admin');
                    }

                    return $query->orderBy('name')->pluck('name', 'name')->all();
                })
                ->disableOptionWhen(fn (string $value, ?User $record): bool => $value === 'super-admin' && ($record?->isSuperAdmin() ?? false))
                ->afterStateHydrated(function (CheckboxList $component, ?User $record): void {
                    if ($record !== null) {
                        $component->state($record->getRoleNames()->values()->all());
                    } else {
                        $component->state(['reader']);
                    }
                })
                ->dehydrated(false)
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.users.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('admin.users.phone'))->searchable(),
                TextColumn::make('email')->label(__('admin.users.email'))->searchable(),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.roles'))
                    ->badge(),
                TextColumn::make('plan')->label(__('admin.users.plan'))->badge(),
                TextColumn::make('status')
                    ->label(__('admin.users.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'trial' => 'success',
                        'pending-approval', 'expired' => 'warning',
                        'suspended', 'banned' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('active_devices_count')
                    ->counts('activeDevices')
                    ->label(__('admin.nav.devices')),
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
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('suspend')
                    ->color('warning')
                    ->visible(fn (User $record): bool => ! $record->isSuperAdmin() && $record->status !== 'suspended')
                    ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $before = ['status' => $record->status];
                        $record->update(['status' => 'suspended']);
                        app(AdminOperationsService::class)->recordAudit(
                            action: 'user.suspended',
                            subject: $record,
                            actor: auth()->user(),
                            before: $before,
                            after: ['status' => 'suspended'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('ban')
                    ->color('danger')
                    ->visible(fn (User $record): bool => ! $record->isSuperAdmin() && $record->status !== 'banned')
                    ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $before = ['status' => $record->status];
                        $record->update(['status' => 'banned']);
                        $record->tokens()->delete();
                        app(AdminOperationsService::class)->recordAudit(
                            action: 'user.banned',
                            subject: $record,
                            actor: auth()->user(),
                            before: $before,
                            after: ['status' => 'banned'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('activate')
                    ->color('success')
                    ->visible(fn (User $record): bool => $record->isBlocked())
                    ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Reactivate user account?')
                    ->modalDescription('This will restore active login and access for this user.')
                    ->action(function (User $record): void {
                        $before = ['status' => $record->status];
                        $record->update(['status' => 'active']);
                        app(AdminOperationsService::class)->recordAudit(
                            action: 'user.activated',
                            subject: $record,
                            actor: auth()->user(),
                            before: $before,
                            after: ['status' => 'active'],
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
