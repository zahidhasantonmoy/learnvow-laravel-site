<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Book;
use App\Models\Coupon;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-ticket';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.coupons');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.coupon_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.coupon_plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Coupon::class) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->required()
                ->maxLength(40)
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state): string => strtoupper(trim($state))),
            TextInput::make('description')
                ->maxLength(255),
            Select::make('type')
                ->required()
                ->options([
                    'percent' => 'Percentage (%)',
                    'fixed_poisha' => 'Fixed Amount (Paisa)',
                ])
                ->default('percent'),
            TextInput::make('value')
                ->label('Discount Value (% or Paisa)')
                ->numeric()
                ->required()
                ->minValue(1),
            Select::make('book_id')
                ->label('Per-Book Scope (leave blank for site-wide)')
                ->searchable()
                ->nullable()
                ->options(fn (): array => Book::query()->orderBy('title')->pluck('title', 'id')->all()),
            TextInput::make('min_order_poisha')
                ->label('Min Order (Paisa)')
                ->numeric()
                ->default(0)
                ->minValue(0),
            TextInput::make('max_discount_poisha')
                ->label('Max Discount Cap (Paisa)')
                ->numeric()
                ->nullable()
                ->minValue(0),
            TextInput::make('usage_limit')
                ->label('Global Usage Limit')
                ->numeric()
                ->nullable()
                ->minValue(1),
            TextInput::make('per_user_limit')
                ->label('Per-User Limit')
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->required(),
            DateTimePicker::make('starts_at')
                ->label('Valid From')
                ->native(false)
                ->seconds(false)
                ->displayFormat('Y-m-d H:i')
                ->placeholder('YYYY-MM-DD HH:MM')
                ->closeOnDateSelection()
                ->nullable(),
            DateTimePicker::make('expires_at')
                ->label('Valid Until')
                ->native(false)
                ->seconds(false)
                ->displayFormat('Y-m-d H:i')
                ->placeholder('YYYY-MM-DD HH:MM')
                ->closeOnDateSelection()
                ->nullable(),
            Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->copyable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('value')
                    ->label('Value')
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->type === 'percent'
                        ? $state.'%'
                        : '৳'.number_format($state / 100, 2)),
                TextColumn::make('book.title')
                    ->label('Scope')
                    ->placeholder('Site-wide'),
                TextColumn::make('used_count')
                    ->label('Used')
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->usage_limit !== null
                        ? "{$state} / {$record->usage_limit}"
                        : (string) $state),
                TextColumn::make('expires_at')->dateTime()->placeholder('No expiry'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'percent' => 'Percent',
                        'fixed_poisha' => 'Fixed',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Coupon $record): bool => (int) $record->used_count === 0)
                    ->authorize(fn (Coupon $record): bool => (int) $record->used_count === 0 && (auth()->user()?->can('delete', $record) ?? false)),
                Action::make('toggle_active')
                    ->label(fn (Coupon $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->color(fn (Coupon $record): string => $record->is_active ? 'warning' : 'success')
                    ->authorize(fn (Coupon $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Coupon $record): void {
                        $before = ['is_active' => $record->is_active];
                        $record->update(['is_active' => ! $record->is_active]);
                        app(AdminOperationsService::class)->recordAudit(
                            action: 'coupon.toggled',
                            subject: $record,
                            actor: auth()->user(),
                            before: $before,
                            after: ['code' => $record->code, 'is_active' => $record->is_active],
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
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
