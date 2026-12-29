<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Book;
use App\Models\Coupon;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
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
                ->label(__('admin.coupons.code'))
                ->required()
                ->maxLength(40)
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state): string => strtoupper(trim($state))),
            TextInput::make('description')
                ->label(__('admin.coupons.description'))
                ->maxLength(255),
            Select::make('type')
                ->label(__('admin.coupons.type'))
                ->required()
                ->options(fn (): array => [
                    'percent' => __('admin.coupons.form_type_percent'),
                    'fixed_poisha' => __('admin.coupons.form_type_fixed'),
                ])
                ->live()
                ->default('percent'),
            TextInput::make('value')
                ->label(__('admin.coupons.form_value'))
                ->numeric()
                ->required()
                ->minValue(1)
                ->maxValue(fn (Get $get): int => $get('type') === 'percent' ? 100 : 10000000)
                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                    if ($get('type') === 'percent' && is_numeric($value) && (int) $value > 100) {
                        $fail(app()->getLocale() === 'bn'
                            ? 'শতকরা ডিসকাউন্ট ১০০%-এর বেশি হতে পারবে না।'
                            : 'Percentage discount cannot exceed 100%.');
                    }

                    if ($get('type') === 'fixed_poisha' && is_numeric($value) && (int) $value > 10000000) {
                        $fail(__('admin.coupons.fixed_value_cap_error'));
                    }
                }),
            Select::make('book_id')
                ->label(__('admin.coupons.form_scope'))
                ->searchable()
                ->nullable()
                ->options(fn (): array => Book::query()->orderBy('title')->pluck('title', 'id')->all()),
            TextInput::make('min_order_poisha')
                ->label(__('admin.coupons.form_min_order'))
                ->numeric()
                ->default(0)
                ->minValue(0),
            TextInput::make('max_discount_poisha')
                ->label(__('admin.coupons.form_max_discount'))
                ->numeric()
                ->nullable()
                ->minValue(0),
            TextInput::make('usage_limit')
                ->label(__('admin.coupons.form_usage_limit'))
                ->numeric()
                ->nullable()
                ->minValue(1),
            TextInput::make('per_user_limit')
                ->label(__('admin.coupons.form_per_user'))
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->required(),
            DateTimePicker::make('starts_at')
                ->label(__('admin.coupons.starts_at'))
                ->native(false)
                ->seconds(false)
                ->displayFormat('Y-m-d H:i')
                ->placeholder('YYYY-MM-DD HH:MM')
                ->closeOnDateSelection()
                ->nullable(),
            DateTimePicker::make('expires_at')
                ->label(__('admin.coupons.expires_at'))
                ->native(false)
                ->seconds(false)
                ->displayFormat('Y-m-d H:i')
                ->placeholder('YYYY-MM-DD HH:MM')
                ->closeOnDateSelection()
                ->nullable()
                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                    $startsAt = $get('starts_at');
                    if (filled($startsAt) && filled($value) && Carbon::parse((string) $value)->lessThanOrEqualTo(Carbon::parse((string) $startsAt))) {
                        $fail(__('admin.coupons.expires_after_starts_error'));
                    }
                }),
            Toggle::make('is_active')
                ->label(__('admin.coupons.active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label(__('admin.coupons.code'))->fontFamily('mono')->searchable()->sortable()->copyable(),
                TextColumn::make('type')
                    ->label(__('admin.coupons.type'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        $t = __('admin.coupons.types.'.$state);

                        return $t === 'admin.coupons.types.'.$state ? ucfirst($state) : $t;
                    }),
                TextColumn::make('value')
                    ->label(__('admin.coupons.value'))
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->type === 'percent'
                        ? BnNumeral::convert($state).'%'
                        : BnNumeral::formatMoney($state)),
                TextColumn::make('book.title')
                    ->label(__('admin.coupons.scope'))
                    ->placeholder(__('admin.coupons.site_wide')),
                TextColumn::make('used_count')
                    ->label(__('admin.coupons.used'))
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $record->usage_limit !== null
                        ? BnNumeral::convert($state).' / '.BnNumeral::convert($record->usage_limit)
                        : BnNumeral::convert($state)),
                TextColumn::make('expires_at')
                    ->label(__('admin.coupons.expires_at'))
                    ->formatStateUsing(fn ($state): ?string => $state ? static::formatDateTime($state) : null)
                    ->placeholder(__('admin.coupons.no_expiry')),
                IconColumn::make('is_active')->boolean()->label(__('admin.coupons.active')),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('admin.coupons.type'))
                    ->options(fn (): array => [
                        'percent' => __('admin.coupons.types.percent'),
                        'fixed_poisha' => __('admin.coupons.types.fixed_poisha'),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make()
                        ->visible(fn (Coupon $record): bool => (int) $record->used_count === 0)
                        ->authorize(fn (Coupon $record): bool => (int) $record->used_count === 0 && (auth()->user()?->can('delete', $record) ?? false)),
                    Action::make('toggle_active')
                        ->label(fn (Coupon $record): string => $record->is_active ? __('admin.coupons.deactivate') : __('admin.coupons.activate'))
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
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
