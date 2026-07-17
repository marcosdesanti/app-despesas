<?php

namespace App\Filament\Resources\CartaoCreditos;

use App\Filament\Resources\CartaoCreditos\Pages\ManageCartaoCreditos;
use App\Models\CartaoCredito;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CartaoCreditoResource extends Resource
{
    protected static ?string $model = CartaoCredito::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('nome')
                    ->required(),
                TextInput::make('limite')
                    ->required()
                    ->numeric(),
                TextInput::make('dia_fechamento')
                    ->required()
                    ->numeric(),
                TextInput::make('dia_vencimento')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('nome')
                    ->searchable(),
                TextColumn::make('limite')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('dia_fechamento')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('dia_vencimento')
                    ->numeric()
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
            'index' => ManageCartaoCreditos::route('/'),
        ];
    }
}
