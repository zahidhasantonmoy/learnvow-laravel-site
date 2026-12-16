<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrintOrderResource\Pages\ListPrintOrders;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Actions\Action;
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

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label('Book')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Edition')
                    ->badge(),
                TextColumn::make('quantity')
                    ->label('Qty')
                    ->sortable(),
                TextColumn::make('shipping_name')
                    ->label('Recipient')
                    ->description(fn (PrintOrder $record): string => trim(($record->shipping_city ?? '').' · '.($record->shipping_phone ?? ''), ' ·')),
                TextColumn::make('assignedPartner.name')
                    ->label('Print Partner')
                    ->placeholder('Unassigned'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'delivered' => 'success',
                        'shipped' => 'info',
                        'printing', 'received' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('tracking_number')
                    ->label('Tracking')
                    ->placeholder('—'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'received' => 'Received',
                        'printing' => 'Printing',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('assign_partner')
                    ->label('Assign Print Partner')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->authorize(fn (PrintOrder $record): bool => auth()->user()?->can('assignPartner', $record) ?? false)
                    ->form([
                        Select::make('assigned_partner_id')
                            ->label('Active Print Partner')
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
                    ->label('Update Status')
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
                            ->required()
                            ->options([
                                'pending' => 'Pending',
                                'received' => 'Received',
                                'printing' => 'Printing',
                                'shipped' => 'Shipped',
                                'delivered' => 'Delivered',
                                'cancelled' => 'Cancelled',
                            ]),
                        TextInput::make('courier')->maxLength(64),
                        TextInput::make('tracking_number')->maxLength(100),
                        Textarea::make('tracking_notes')->rows(3)->maxLength(1000),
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
            ]);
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
