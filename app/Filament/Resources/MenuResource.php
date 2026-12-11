<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Models\Menu;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Daftar Menu';

    protected static ?string $navigationGroup = 'Master Data';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Menu')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Menu')
                            ->required()
                            ->maxLength(150),
                        Forms\Components\TextInput::make('base_price')
                            ->label('Harga Dasar (Rp)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                        Forms\Components\TextInput::make('stock')
                            ->label('Stok Porsi')
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->placeholder('Kosongkan = Unlimited')
                            ->helperText('Kosongkan jika stok tidak dibatasi; isi 0 jika habis.'),
                        Forms\Components\TextInput::make('badge')
                            ->label('Badge / Label')
                            ->placeholder('Contoh: Pedas, Favorit')
                            ->maxLength(50),
                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('modifierGroups')
                            ->label('Grup Varian / Topping')
                            ->relationship('modifierGroups', 'name')
                            ->multiple()
                            ->preload()
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_available')
                            ->label('Tersedia (Aktif di Katalog)')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Foto Hidangan')
                    ->schema([
                        Forms\Components\FileUpload::make('image')
                            ->label('Foto Menu')
                            ->image()
                            ->directory('menus')
                            ->visibility('public')
                            ->maxSize(2048),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Foto')
                    ->circular(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Menu')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('base_price')
                    ->label('Harga')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state === null ? 'Unlimited' : ($state . ' porsi'))
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        (int) $state <= 0 => 'danger',
                        (int) $state <= 10 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('badge')
                    ->label('Badge')
                    ->badge()
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('is_available')
                    ->label('Tersedia'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('Status Ketersediaan'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}
