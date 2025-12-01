<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookResource\Pages;
use App\Filament\Resources\BookResource\RelationManagers;
use App\Models\Book;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Library Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Book Information')
                    ->description('Enter the basic book details')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('isbn')
                            ->label('ISBN')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(32),
                        TextInput::make('published_year')
                            ->label('Publication Year')
                            ->numeric()
                            ->minValue(1000)
                            ->maxValue(date('Y'))
                            ->nullable(),
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Classification')
                    ->description('Categorize and organize the book')
                    ->schema([
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                            ]),
                        Select::make('publisher_id')
                            ->label('Publisher')
                            ->relationship('publisher', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                            ]),
                        Select::make('authors')
                            ->label('Authors')
                            ->multiple()
                            ->relationship('authors', 'name')
                            ->preload()
                            ->searchable()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Inventory')
                    ->description('Manage book copies and availability')
                    ->schema([
                        TextInput::make('total_copies')
                            ->label('Total Copies')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required(),
                        TextInput::make('available_copies')
                            ->label('Available Copies')
                            ->numeric()
                            ->default(1)
                            ->minValue(0)
                            ->required()
                            ->helperText('Number of copies currently available for borrowing'),
                    ])
                    ->columns(2),

                Section::make('Cover Image')
                    ->schema([
                        FileUpload::make('image')
                            ->label('Book Cover')
                            ->image()
                            ->disk('public')
                            ->directory('books')
                            ->visibility('public')
                            ->imageEditor()
                            ->nullable()
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Cover')
                    ->square()
                    ->defaultImageUrl(url('/images/default-book.png')),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->limit(40),
                Tables\Columns\TextColumn::make('isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('ISBN copied!')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('publisher.name')
                    ->label('Publisher')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TagsColumn::make('authors.name')
                    ->label('Authors')
                    ->limit(2),
                Tables\Columns\TextColumn::make('available_copies')
                    ->label('Available')
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn($record) => "{$record->available_copies}/{$record->total_copies}"),
                Tables\Columns\TextColumn::make('published_year')
                    ->label('Year')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Added')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->preload(),
                SelectFilter::make('publisher')
                    ->relationship('publisher', 'name')
                    ->preload(),
                Tables\Filters\Filter::make('available')
                    ->label('Available Only')
                    ->query(fn(Builder $query): Builder => $query->where('available_copies', '>', 0)),
                Tables\Filters\Filter::make('unavailable')
                    ->label('Unavailable')
                    ->query(fn(Builder $query): Builder => $query->where('available_copies', '=', 0)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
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
            'index' => Pages\ListBooks::route('/'),
            'create' => Pages\CreateBook::route('/create'),
            'edit' => Pages\EditBook::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}

