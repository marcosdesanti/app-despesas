<?php

namespace App\Filament\Resources\Transacaos;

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

class TransacaoResource extends Resource
{
    protected static ?string $model = Transacao::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Select::make('conta_id')
                    ->relationship('conta', 'id'),
                Select::make('cartao_id')
                    ->relationship('cartao', 'id'),
                Select::make('tipo')
                    ->options(TipoTransacao::class)
                    ->required(),
                TextInput::make('valor')
                    ->required()
                    ->numeric(),
                DatePicker::make('data')
                    ->required(),
                Select::make('categoria_id')
                    ->relationship('categoria', 'id'),
                TextInput::make('descricao'),
                Select::make('status')
                    ->options(StatusTransacao::class)
                    ->default('pago')
                    ->required(),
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
                TextColumn::make('conta.id')
                    ->searchable(),
                TextColumn::make('cartao.id')
                    ->searchable(),
                TextColumn::make('tipo')
                    ->badge()
                    ->searchable(),
                TextColumn::make('valor')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('data')
                    ->date()
                    ->sortable(),
                TextColumn::make('categoria.id')
                    ->searchable(),
                TextColumn::make('descricao')
                    ->searchable(),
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
