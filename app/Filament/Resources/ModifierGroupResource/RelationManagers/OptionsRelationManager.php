<?php

namespace App\Filament\Resources\ModifierGroupResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'options';

    protected static ?string $title = 'Daftar Opsi Varian';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Opsi')
                    ->placeholder('Contoh: Lv 2 - Sedang, + Telur Ceplok')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('extra_price')
                    ->label('Biaya Tambahan (Rp)')
                    ->required()
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),
                Forms\Components\Toggle::make('is_available')
                    ->label('Stok Tersedia')
                    ->default(true)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Opsi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('extra_price')
                    ->label('Biaya Tambahan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_available')
                    ->label('Tersedia'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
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
}
