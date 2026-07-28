<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompraResource\Pages;
use App\Models\Compra;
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

class CompraResource extends Resource
{
    protected static ?string $model = Compra::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Forms\Components\Select::make('estabelecimento_id')
                    ->relationship('estabelecimento', 'nome')
                    ->required(),
                Forms\Components\Select::make('transacao_id')
                    ->relationship('transacao', 'id')
                    ->nullable(),
                Forms\Components\DatePicker::make('data_compra')
                    ->required(),
                Forms\Components\TextInput::make('valor_total')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('desconto')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('forma_pagamento'),
                Forms\Components\TextInput::make('chave_acesso_nfce')
                    ->maxLength(44),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('estabelecimento.nome')
                    ->label('Estabelecimento')
                    ->searchable(),
                Tables\Columns\TextColumn::make('data_compra')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('valor_total')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('itens_count')
                    ->label('Itens')
                    ->counts('itens'),
                Tables\Columns\IconColumn::make('transacao_id')
                    ->label('Vinculado')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estabelecimento')
                    ->relationship('estabelecimento', 'nome'),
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
            'index' => Pages\ListCompras::route('/'),
            'create' => Pages\CreateCompra::route('/create'),
            'edit' => Pages\EditCompra::route('/{record}/edit'),
        ];
    }
}
