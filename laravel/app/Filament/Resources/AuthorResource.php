<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Models\Author;
use App\Models\User;
use App\Services\AuthorApplicationService;
use App\Services\AuthorStudioService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static string | UnitEnum | null $navigationGroup = 'Operations';

    protected static ?string $navigationLabel = 'Author Applications';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pen_name')->label('Pen Name')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Reader Account')->searchable(),
                TextColumn::make('user.phone')->label('Phone'),
                TextColumn::make('type')->badge(),
                TextColumn::make('revenue_share_pct')->label('Share %')->suffix('%'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'suspended' => 'Suspended',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->visible(fn (Author $record): bool => $record->status === 'pending')
                    ->authorize(fn (Author $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->requiresConfirmation()
                    ->action(function (Author $record): void {
                        app(AuthorApplicationService::class)->approve(
                            author: $record,
                            approver: auth()->user(),
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Author $record): bool => $record->status === 'pending')
                    ->authorize(fn (Author $record): bool => auth()->user()?->can('approve', $record) ?? false)
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Author $record, array $data): void {
                        app(AuthorApplicationService::class)->reject(
                            author: $record,
                            reviewer: auth()->user(),
                            reason: (string) $data['reason'],
                            ip: request()->ip(),
                            userAgent: request()->userAgent(),
                        );
                    }),
                Action::make('suspend')
                    ->label('Suspend Author')
                    ->color('danger')
                    ->visible(fn (Author $record): bool => $record->status === 'approved')
                    ->authorize(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->form([
                        Textarea::make('reason')
                            ->label('Suspension Reason')
                            ->helperText('Stops new sales immediately while existing buyers keep permanent access.')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (Author $record, array $data): void {
                        app(AuthorStudioService::class)->suspendAuthor(
                            author: $record,
                            superAdmin: auth()->user(),
                            reason: (string) $data['reason'],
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
            'index' => ListAuthors::route('/'),
        ];
    }
}
