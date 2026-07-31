<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdutoResource\Pages;
use App\Models\Produto;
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

class ProdutoResource extends Resource
{
    protected static ?string $model = Produto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('ean')
                    ->label('EAN')
                    ->maxLength(14)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('codigo_interno'),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->nullable(),
                Forms\Components\Select::make('ultimo_estabelecimento_id')
                    ->label('Último estabelecimento')
                    ->relationship('ultimoEstabelecimento', 'nome')
                    ->nullable(),
                Forms\Components\TextInput::make('ultimo_preco')
                    ->label('Último preço')
                    ->numeric()
                    ->step(0.01),
                Forms\Components\DatePicker::make('ultima_compra_data')
                    ->label('Última compra')
                    ->displayFormat('d/m/Y'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ean')
                    ->label('EAN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
                Tables\Columns\TextColumn::make('ultimo_estabelecimento.nome')
                    ->label('Último estabelecimento'),
                Tables\Columns\TextColumn::make('ultimo_preco')
                    ->label('Último preço')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('ultima_compra_data')
                    ->label('Última compra')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->date('d/m/Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->relationship('categoria', 'nome'),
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
            'index' => Pages\ListProdutos::route('/'),
            'create' => Pages\CreateProduto::route('/create'),
            'edit' => Pages\EditProduto::route('/{record}/edit'),
        ];
    }
}
