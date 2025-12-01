<?php

namespace App\Filament\Resources;

use App\Enums\BookUserStatus;
use App\Filament\Resources\BookUserResource\Pages;
use App\Filament\Resources\BookUserResource\RelationManagers;
use App\Models\Book;
use App\Models\BookUser;
use Filament\Forms;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BookUserResource extends Resource
{
    protected static ?string $model = BookUser::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Loans';

    protected static ?string $modelLabel = 'Loan';

    protected static ?string $pluralModelLabel = 'Loans';

    protected static ?string $navigationGroup = 'Library Management';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Loan Information')
                ->description('Manage book borrowing details')
                ->schema([
                    Select::make('user_id')
                        ->label('User')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->required()
                        ->preload(),

                    Select::make('borrowable_id')
                        ->label('Book')
                        ->options(Book::pluck('title', 'id'))
                        ->searchable()
                        ->required(),

                    Forms\Components\Hidden::make('borrowable_type')
                        ->default(Book::class),
                ])
                ->columns(2),

            Section::make('Dates')
                ->description('Borrowing timeline')
                ->schema([
                    DateTimePicker::make('borrowed_at')
                        ->label('Borrowed At')
                        ->default(now())
                        ->required(),

                    DateTimePicker::make('due_date')
                        ->label('Due Date')
                        ->default(now()->addDays(14))
                        ->required()
                        ->helperText('Standard loan period is 14 days'),

                    DateTimePicker::make('returned_at')
                        ->label('Returned At')
                        ->nullable(),

                    TextInput::make('renewal_count')
                        ->label('Renewals')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(2)
                        ->helperText('Maximum 2 renewals allowed'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('borrowable.title')
                    ->label('Book')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('borrowed_at')
                    ->label('Borrowed')
                    ->dateTime('M d, Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->color(fn($record) => $record->due_date < now() && !$record->returned_at ? 'danger' : null),
                Tables\Columns\TextColumn::make('returned_at')
                    ->label('Returned')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->placeholder('Not returned')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('renewal_count')
                    ->label('Renewals')
                    ->badge()
                    ->color(fn($state) => $state >= 2 ? 'warning' : 'success')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(function ($record) {
                        if ($record->returned_at) {
                            return 'Returned';
                        } elseif ($record->due_date < now()) {
                            return 'Overdue';
                        } else {
                            return 'Active';
                        }
                    })
                    ->colors([
                        'success' => 'Returned',
                        'danger' => 'Overdue',
                        'warning' => 'Active',
                    ]),
            ])
            ->filters([
                SelectFilter::make('user')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('active')
                    ->label('Active Loans')
                    ->query(fn(Builder $query): Builder => $query->whereNull('returned_at')),
                Tables\Filters\Filter::make('overdue')
                    ->label('Overdue')
                    ->query(fn(Builder $query): Builder => $query
                        ->whereNull('returned_at')
                        ->where('due_date', '<', now())),
                Tables\Filters\Filter::make('returned')
                    ->label('Returned')
                    ->query(fn(Builder $query): Builder => $query->whereNotNull('returned_at')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('markReturned')
                    ->label('Return')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(function (BookUser $record) {
                        $record->update(['returned_at' => now()]);

                        // Increment available copies
                        $book = Book::find($record->borrowable_id);
                        if ($book) {
                            $book->increment('available_copies');
                        }
                    })
                    ->requiresConfirmation()
                    ->visible(fn($record) => !$record->returned_at),
                Tables\Actions\Action::make('renew')
                    ->label('Renew')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->action(function (BookUser $record) {
                        $record->update([
                            'due_date' => $record->due_date->addDays(14),
                            'renewal_count' => $record->renewal_count + 1,
                        ]);
                    })
                    ->requiresConfirmation()
                    ->visible(fn($record) => !$record->returned_at && $record->renewal_count < 2 && $record->due_date >= now()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('markReturned')
                        ->label('Mark as Returned')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                if (!$record->returned_at) {
                                    $record->update(['returned_at' => now()]);

                                    $book = Book::find($record->borrowable_id);
                                    if ($book) {
                                        $book->increment('available_copies');
                                    }
                                }
                            }
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('borrowed_at', 'desc')
            ->actionsColumnLabel('Actions');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookUsers::route('/'),
            'create' => Pages\CreateBookUser::route('/create'),
            'edit' => Pages\EditBookUser::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereNull('returned_at')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdueCount = static::getModel()::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();

        return $overdueCount > 0 ? 'danger' : 'success';
    }
}

