<?php

namespace App\Filament\Resources\Parcelas;

use App\Filament\Resources\Parcelas\Pages\ManageParcelas;
use App\Models\Parcela;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ParcelaResource extends Resource
{
    protected static ?string $model = Parcela::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('transacao_id')
                    ->relationship('transacao', 'id')
                    ->required(),
                TextInput::make('numero_parcela')
                    ->required()
                    ->numeric(),
                TextInput::make('total_parcelas')
                    ->required()
                    ->numeric(),
                TextInput::make('valor')
                    ->required()
                    ->numeric(),
                DatePicker::make('data_vencimento')
                    ->displayFormat('d/m/Y')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transacao.id')
                    ->searchable(),
                TextColumn::make('numero_parcela')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_parcelas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('valor')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('data_vencimento')
                    ->date('d/m/Y')
                    ->sortable(),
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
            'index' => ManageParcelas::route('/'),
        ];
    }
}
