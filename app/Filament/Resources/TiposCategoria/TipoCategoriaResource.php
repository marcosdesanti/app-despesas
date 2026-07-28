<?php

namespace App\Filament\Resources\TiposCategoria;

use App\Filament\Resources\TiposCategoria\Pages\ManageTipoCategorias;
use App\Models\TipoCategoria;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TipoCategoriaResource extends Resource
{
    protected static ?string $model = TipoCategoria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Configurações';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required(),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),
                Textarea::make('descricao'),
                Toggle::make('protegido')
                    ->disabled(fn (?TipoCategoria $record) => $record?->protegido ?? false)
                    ->visible(fn () => auth()->user()?->funcao === 'admin'),
                TextInput::make('ordem')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->searchable(),
                TextColumn::make('slug')
                    ->badge()
                    ->searchable(),
                TextColumn::make('descricao')
                    ->limit(40)
                    ->toggleable(),
                IconColumn::make('protegido')
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->label('Protegido'),
                TextColumn::make('ordem')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->hidden(fn (TipoCategoria $record): bool => $record->protegido),
                DeleteAction::make()
                    ->hidden(fn (TipoCategoria $record): bool => $record->protegido),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->hidden(fn (): bool => true),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTipoCategorias::route('/'),
        ];
    }
}
