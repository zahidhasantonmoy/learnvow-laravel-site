<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
                ->label(__('admin.users.name'))
                ->required()
                ->maxLength(120),
            TextInput::make('email')
                ->label(__('admin.users.email'))
                ->email()
                ->maxLength(191)
                ->autocomplete('off')
                ->unique(ignoreRecord: true),
            TextInput::make('phone')
                ->label(__('admin.users.phone'))
                ->tel()
                ->maxLength(24)
                ->unique(ignoreRecord: true),
            TextInput::make('password')
                ->label(__('admin.users.password'))
                ->password()
                ->autocomplete('new-password')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->minLength(8)
                ->maxLength(128),
            Select::make('status')
                ->label(__('admin.users.status'))
                ->required()
                ->options(fn (): array => collect(User::ACCOUNT_STATUSES)
                    ->mapWithKeys(fn (string $status): array => [$status => __("admin.users.statuses.{$status}")])
                    ->all())
                ->default('active')
                ->disabled(fn (?User $record): bool => $record?->isSuperAdmin() ?? false),
            Select::make('plan')
                ->label(__('admin.users.plan'))
                ->required()
                ->options(fn (): array => [
                    'free' => __('admin.users.plans.free'),
                    'pay_per_book' => __('admin.users.plans.pay_per_book'),
                    'premium' => __('admin.users.plans.premium'),
                ])
                ->default('free'),
            Select::make('locale')
                ->label(__('admin.users.locale'))
                ->required()
                ->options([
                    'en' => 'English',
                    'bn' => 'বাংলা',
                ])
                ->default('en'),
            CheckboxList::make('role_names')
                ->label(__('admin.users.roles_limit_label'))
                ->options(function (?User $record): array {
                    $query = Role::query()->where('name', '!=', 'guest');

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
                TextColumn::make('name')
                    ->label(__('admin.users.name'))
                    ->description(function (User $record): ?string {
                        $parts = array_filter([
                            $record->email,
                            $record->phone ? BnNumeral::convert($record->phone) : null,
                        ]);

                        return $parts !== [] ? implode(' · ', $parts) : null;
                    })
                    ->searchable(['name', 'email', 'phone'])
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('admin.users.phone'))
                    ->searchable()
                    ->formatStateUsing(fn (?string $state): ?string => $state !== null ? BnNumeral::convert($state) : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label(__('admin.users.email'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.roles'))
                    ->badge(),
                TextColumn::make('plan')
                    ->label(__('admin.users.plan'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.users.plans.{$state}")),
                TextColumn::make('status')
                    ->label(__('admin.users.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("admin.users.statuses.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'trial' => 'success',
                        'pending-approval', 'expired' => 'warning',
                        'suspended', 'banned' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('active_devices_count')
                    ->counts('activeDevices')
                    ->label(__('admin.nav.devices'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.users.status'))
                    ->options(fn (): array => collect(User::ACCOUNT_STATUSES)
                        ->mapWithKeys(fn (string $status): array => [$status => __("admin.users.statuses.{$status}")])
                        ->all()),
                SelectFilter::make('plan')
                    ->label(__('admin.users.plan'))
                    ->options(fn (): array => [
                        'free' => __('admin.users.plans.free'),
                        'pay_per_book' => __('admin.users.plans.pay_per_book'),
                        'premium' => __('admin.users.plans.premium'),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('suspend')
                        ->label(__('admin.users.suspend'))
                        ->color('warning')
                        ->visible(fn (User $record): bool => ! $record->isSuperAdmin() && $record->status !== 'suspended')
                        ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                        ->requiresConfirmation()
                        ->modalHeading(__('admin.users.confirm_suspend'))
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
                        ->label(__('admin.users.ban'))
                        ->color('danger')
                        ->visible(fn (User $record): bool => ! $record->isSuperAdmin() && $record->status !== 'banned')
                        ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                        ->requiresConfirmation()
                        ->modalHeading(__('admin.users.confirm_ban'))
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
                        ->label(__('admin.users.activate'))
                        ->color('success')
                        ->visible(fn (User $record): bool => $record->isBlocked())
                        ->authorize(fn (User $record): bool => auth()->user()?->can('suspendOrBan', $record) ?? false)
                        ->requiresConfirmation()
                        ->modalHeading(fn (): string => app()->getLocale() === 'bn' ? __('admin.users.confirm_activate') : 'Reactivate user account?')
                        ->modalDescription(__('admin.users.confirm_activate_desc'))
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
                ])->tooltip(__('admin.common.actions')),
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
