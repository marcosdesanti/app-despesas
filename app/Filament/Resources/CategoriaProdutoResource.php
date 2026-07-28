<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoriaProdutoResource\Pages;
use App\Models\CategoriaProduto;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class CategoriaProdutoResource extends Resource
{
    protected static ?string $model = CategoriaProduto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\ColorColumn::make('cor'),
                Tables\Columns\TextColumn::make('produtos_count')
                    ->label('Produtos')
                    ->counts('produtos'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
