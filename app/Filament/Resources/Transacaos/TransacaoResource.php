<?php

namespace App\Filament\Resources\Transacaos;

use App\Enums\FormaPagamento;
use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Filament\Resources\Transacaos\Pages\ManageTransacaos;
use App\Models\Transacao;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TransacaoResource extends Resource
{
    protected static ?string $model = Transacao::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),

                Select::make('conta_id')
                    ->relationship('conta', 'nome'),
                Select::make('cartao_id')
                    ->relationship('cartao', 'nome'),
                Select::make('fatura_id')
                    ->relationship('fatura', 'id'),
                Select::make('tipo')
                    ->options(TipoTransacao::class)
                    ->required(),
                TextInput::make('valor')
                    ->required()
                    ->numeric(),
                DatePicker::make('data')
                    ->displayFormat('d/m/Y')
                    ->required(),
                Select::make('categoria_id')
                    ->relationship('categoria', 'nome'),
                TextInput::make('descricao'),
                Select::make('status')
                    ->options(StatusTransacao::class)
                    ->default('pago')
                    ->required(),

                Select::make('forma_pagamento')
                    ->options(FormaPagamento::class),
                Toggle::make('recorrente')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),

                TextColumn::make('conta.nome')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('cartao.nome')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('tipo')
                    ->badge()
                    ->searchable(),
                TextColumn::make('valor')
                    ->numeric()
                    ->sortable()
                    ->money('BRL'),
                TextColumn::make('data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('categoria.nome')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('descricao')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('forma_pagamento')
                    ->badge()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                IconColumn::make('recorrente')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransacaos::route('/'),
        ];
    }
}
