<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegraCategorizacaoResource\Pages;
use App\Models\RegraCategorizacao;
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
use UnitEnum;

class RegraCategorizacaoResource extends Resource
{
    protected static ?string $model = RegraCategorizacao::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Section::make('Como funciona')
                    ->description('Ao importar uma NFC-e, o sistema compara automaticamente o nome de cada item com estas palavras-chave para classificar o produto na categoria correspondente.')
                    ->compact(),
                Forms\Components\TextInput::make('palavra_chave')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('palavra_chave')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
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
            'index' => Pages\ListRegraCategorizacaos::route('/'),
            'create' => Pages\CreateRegraCategorizacao::route('/create'),
            'edit' => Pages\EditRegraCategorizacao::route('/{record}/edit'),
        ];
    }
}
