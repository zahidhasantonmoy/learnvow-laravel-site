<?php

namespace App\Filament\PrintPartner\Resources;

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages\ListAssignedPrintOrders;
use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages\ViewAssignedPrintOrder;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AssignedPrintOrderResource extends Resource
{
    protected static ?string $model = PrintOrder::class;

    protected static ?string $slug = 'assigned-print-orders';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-printer';

    public static function getNavigationLabel(): string
    {
        return __('print_partner.queue_nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $active = PrintOrder::query()
            ->where('type', 'bd_pod')
            ->where('assigned_partner_id', auth()->id() ?? 0)
            ->whereIn('status', ['received', 'printing', 'ready', 'shipped'])
            ->count();

        return $active > 0 ? BnNumeral::convert($active) : null;
    }

    public static function getModelLabel(): string
    {
        return __('print_partner.queue_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('print_partner.queue_plural');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('print-partner');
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('type', 'bd_pod')
            ->where('assigned_partner_id', auth()->id() ?? 0);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(fn (): string => __('print_partner.empty.queue_heading'))
            ->columns([
                TextColumn::make('order.order_number')
                    ->label(__('print_partner.cols.order_number'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('book.title')
                    ->label(__('print_partner.cols.book'))
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label(__('print_partner.cols.qty'))
                    ->formatStateUsing(fn ($state): string => BnNumeral::convert((int) $state)),
                TextColumn::make('shipping_city')
                    ->label(__('print_partner.cols.ship_to'))
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('print_partner.cols.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('print_partner.statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'received' => 'gray',
                        'printing' => 'warning',
                        'ready' => 'primary',
                        'shipped' => 'info',
                        'delivered' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('courier')
                    ->label(__('print_partner.cols.courier'))
                    ->description(fn (PrintOrder $record): ?string => $record->tracking_number)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tracking_number')
                    ->label(__('print_partner.cols.tracking_number'))
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tracking_notes')
                    ->label(__('print_partner.cols.notes'))
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('print_partner.cols.status'))
                    ->options([
                        'received' => __('print_partner.statuses.received'),
                        'printing' => __('print_partner.statuses.printing'),
                        'ready' => __('print_partner.statuses.ready'),
                        'shipped' => __('print_partner.statuses.shipped'),
                        'delivered' => __('print_partner.statuses.delivered'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('print_partner.view_detail'))
                    ->icon('heroicon-o-eye'),
                Action::make('update_pipeline')
                    ->label(__('print_partner.update_status'))
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->authorize(fn (PrintOrder $record): bool => auth()->user()?->can('updateStatus', $record) ?? false)
                    ->fillForm(fn (PrintOrder $record): array => [
                        'status' => in_array($record->status, PrintOrder::PIPELINE_STATUSES, true) ? $record->status : 'received',
                        'courier' => $record->courier,
                        'tracking_number' => $record->tracking_number,
                        'tracking_notes' => $record->tracking_notes,
                    ])
                    ->form(fn (PrintOrder $record): array => [
                        Select::make('status')
                            ->label(__('print_partner.pipeline_label'))
                            ->required()
                            ->live()
                            ->options(function () use ($record): array {
                                $allowed = PrintOrder::PARTNER_ALLOWED_TRANSITIONS[(string) $record->status] ?? PrintOrder::PIPELINE_STATUSES;
                                $opts = [];
                                foreach ($allowed as $st) {
                                    $opts[$st] = __('print_partner.statuses.'.$st);
                                }

                                return $opts;
                            }),
                        TextInput::make('courier')
                            ->label(__('print_partner.cols.courier'))
                            ->required(fn ($get): bool => $get('status') === 'shipped')
                            ->maxLength(64),
                        TextInput::make('tracking_number')
                            ->label(__('print_partner.cols.tracking_number'))
                            ->required(fn ($get): bool => $get('status') === 'shipped')
                            ->maxLength(100),
                        Textarea::make('tracking_notes')
                            ->label(__('print_partner.notes_label'))
                            ->rows(3)
                            ->maxLength(1000),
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
            'index' => ListAssignedPrintOrders::route('/'),
            'view' => ViewAssignedPrintOrder::route('/{record}'),
        ];
    }
}
