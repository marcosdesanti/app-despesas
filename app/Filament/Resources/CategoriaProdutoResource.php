<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoriaProdutoResource\Pages;
use App\Models\CategoriaProduto;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class CategoriaProdutoResource extends Resource
{
    protected static ?string $model = CategoriaProduto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static string|UnitEnum|null $navigationGroup = 'Compras';
    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('icone')
                    ->maxLength(50),
                Forms\Components\ColorPicker::make('cor'),
                Forms\Components\Toggle::make('ativo')
                    ->label('Ativo')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\ColorColumn::make('cor'),
                Tables\Columns\IconColumn::make('ativo')
                    ->label('Ativo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('produtos_count')
                    ->label('Produtos')
                    ->counts('produtos'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (CategoriaProduto $record): bool => $record->sistema),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategoriaProdutos::route('/'),
            'create' => Pages\CreateCategoriaProduto::route('/create'),
            'edit' => Pages\EditCategoriaProduto::route('/{record}/edit'),
        ];
    }
}
