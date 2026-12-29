<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrintOrderResource\Pages\ListPrintOrders;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PrintOrderResource extends Resource
{
    protected static ?string $model = PrintOrder::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-printer';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.print_orders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.print_order_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.print_order_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function getNavigationBadge(): ?string
    {
        $open = PrintOrder::query()->whereIn('status', ['pending', 'received', 'printing'])->count();

        return $open > 0 ? BnNumeral::convert($open) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label(__('admin.print_orders.order_number'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label(__('admin.print_orders.book'))
                    ->description(fn (PrintOrder $record): string => (string) ($record->shipping_city ?? ''))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('admin.print_orders.edition'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.print_orders.types.'.$state);

                        return $t === 'admin.print_orders.types.'.$state ? strtoupper($state) : $t;
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity')
                    ->label(__('admin.print_orders.qty'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state))
                    ->sortable(),
                TextColumn::make('shipping_name')
                    ->label(__('admin.print_orders.recipient'))
                    ->description(fn (PrintOrder $record): string => $record->shipping_phone ? BnNumeral::convert($record->shipping_phone) : '')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assignedPartner.name')
                    ->label(__('admin.print_orders.partner'))
                    ->placeholder(__('admin.print_orders.unassigned')),
                TextColumn::make('status')
                    ->label(__('admin.print_orders.status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.print_orders.statuses.'.$state);

                        return $t === 'admin.print_orders.statuses.'.$state ? ucfirst($state) : $t;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'delivered' => 'success',
                        'shipped' => 'info',
                        'printing', 'received', 'ready' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('tracking_number')
                    ->label(__('admin.print_orders.tracking'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('admin.print_orders.created_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.print_orders.type'))
                    ->options(fn (): array => [
                        'bd_pod' => __('admin.print_orders.types.bd_pod'),
                        'print_pdf' => __('admin.print_orders.types.print_pdf'),
                        'intl_pod' => __('admin.print_orders.types.intl_pod'),
                    ]),
                SelectFilter::make('status')
                    ->label(__('admin.print_orders.status'))
                    ->options(fn (): array => [
                        'pending' => __('admin.print_orders.statuses.pending'),
                        'received' => __('admin.print_orders.statuses.received'),
                        'printing' => __('admin.print_orders.statuses.printing'),
                        'ready' => __('admin.print_orders.statuses.ready'),
                        'shipped' => __('admin.print_orders.statuses.shipped'),
                        'delivered' => __('admin.print_orders.statuses.delivered'),
                        'cancelled' => __('admin.print_orders.statuses.cancelled'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('assign_partner')
                        ->label(__('admin.print_orders.assign_partner'))
                        ->icon('heroicon-o-user-plus')
                        ->color('primary')
                        ->visible(fn (PrintOrder $record): bool => $record->type === 'bd_pod')
                        ->authorize(fn (PrintOrder $record): bool => auth()->user()?->can('assignPartner', $record) ?? false)
                        ->form([
                            Select::make('assigned_partner_id')
                                ->label(__('admin.print_orders.active_partner'))
                                ->required()
                                ->options(fn (): array => User::query()
                                    ->role('print-partner')
                                    ->where('status', 'active')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all()),
                        ])
                        ->action(function (PrintOrder $record, array $data): void {
                            app(AdminOperationsService::class)->assignPrintPartner(
                                printOrder: $record,
                                actor: auth()->user(),
                                partnerId: (int) $data['assigned_partner_id'],
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                    Action::make('update_status')
                        ->label(__('admin.print_orders.update_status'))
                        ->icon('heroicon-o-truck')
                        ->color('warning')
                        ->authorize(fn (PrintOrder $record): bool => auth()->user()?->can('updateStatus', $record) ?? false)
                        ->fillForm(fn (PrintOrder $record): array => [
                            'status' => $record->status,
                            'courier' => $record->courier,
                            'tracking_number' => $record->tracking_number,
                            'tracking_notes' => $record->tracking_notes,
                        ])
                        ->form([
                            Select::make('status')
                                ->label(__('admin.print_orders.status'))
                                ->required()
                                ->options(fn (): array => [
                                    'pending' => __('admin.print_orders.statuses.pending'),
                                    'received' => __('admin.print_orders.statuses.received'),
                                    'printing' => __('admin.print_orders.statuses.printing'),
                                    'ready' => __('admin.print_orders.statuses.ready'),
                                    'shipped' => __('admin.print_orders.statuses.shipped'),
                                    'delivered' => __('admin.print_orders.statuses.delivered'),
                                    'cancelled' => __('admin.print_orders.statuses.cancelled'),
                                ]),
                            TextInput::make('courier')->label(__('admin.print_orders.courier'))->maxLength(64),
                            TextInput::make('tracking_number')->label(__('admin.print_orders.tracking'))->maxLength(100),
                            Textarea::make('tracking_notes')->label(__('admin.print_orders.notes'))->rows(3)->maxLength(1000),
                        ])
                        ->action(function (PrintOrder $record, array $data): void {
                            app(AdminOperationsService::class)->updatePrintOrderStatus(
                                printOrder: $record,
                                actor: auth()->user(),
                                status: (string) $data['status'],
                                trackingNumber: $data['tracking_number'] ?? null,
                                courier: $data['courier'] ?? null,
                                trackingNotes: $data['tracking_notes'] ?? null,
                                ip: request()->ip(),
                                userAgent: request()->userAgent(),
                            );
                        }),
                ])->tooltip(__('admin.common.actions')),
            ]);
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
            'index' => ListPrintOrders::route('/'),
        ];
    }
}
