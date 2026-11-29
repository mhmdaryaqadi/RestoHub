<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModifierGroupResource\Pages;
use App\Filament\Resources\ModifierGroupResource\RelationManagers\OptionsRelationManager;
use App\Models\ModifierGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ModifierGroupResource extends Resource
{
    protected static ?string $model = ModifierGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Varian & Topping';

    protected static ?string $navigationGroup = 'Master Data';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Grup Varian')
                    ->placeholder('Contoh: Pilih Tingkat Pedas, Pilihan Tambahan')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('max_selection')
                    ->label('Maksimal Pilihan')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1),
                Forms\Components\Toggle::make('is_required')
                    ->label('Wajib Dipilih Pelanggan')
                    ->default(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Grup Varian')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_required')
                    ->label('Wajib')
                    ->boolean()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('max_selection')
                    ->label('Maks. Pilihan')
                    ->numeric()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('options_count')
                    ->counts('options')
                    ->label('Jumlah Opsi')
                    ->alignCenter()
                    ->sortable(),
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
        return [
            OptionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListModifierGroups::route('/'),
            'create' => Pages\CreateModifierGroup::route('/create'),
            'edit' => Pages\EditModifierGroup::route('/{record}/edit'),
        ];
    }
}
