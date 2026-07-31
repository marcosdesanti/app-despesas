<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EstabelecimentoResource\Pages;
use App\Models\Estabelecimento;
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

class EstabelecimentoResource extends Resource
{
    protected static ?string $model = Estabelecimento::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('nome_fiscal')
                    ->maxLength(255),
                Forms\Components\TextInput::make('cnpj')
                    ->maxLength(18)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('endereco')
                    ->maxLength(255),
                Forms\Components\TextInput::make('telefone')
                    ->label('Telefone')
                    ->maxLength(20),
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
                Tables\Columns\TextColumn::make('cnpj')
                    ->searchable(),
                Tables\Columns\TextColumn::make('telefone')
                    ->label('Telefone'),
                Tables\Columns\TextColumn::make('ultima_compra_data')
                    ->label('Última compra')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('compras_count')
                    ->label('Compras')
                    ->counts('compras'),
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
            'index' => Pages\ListEstabelecimentos::route('/'),
            'create' => Pages\CreateEstabelecimento::route('/create'),
            'edit' => Pages\EditEstabelecimento::route('/{record}/edit'),
        ];
    }
}
