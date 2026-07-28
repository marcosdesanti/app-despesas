<?php

namespace App\Filament\Resources\Contas;

use App\Filament\Resources\Contas\Pages\ManageContas;
use App\Models\Conta;
use App\Models\TipoConta;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContaResource extends Resource
{
    protected static ?string $model = Conta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipo_conta_id')
                    ->label('Tipo')
                    ->options(fn (): array => TipoConta::ordenados()->get()->pluck('nome', 'id')->toArray())
                    ->live()
                    ->nullable(),
                Select::make('users')
                    ->multiple()
                    ->relationship('users', 'name')
                    ->default(fn (): array => [auth()->id()])
                    ->rules([
                        fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get) {
                            $tipoContaId = $get('tipo_conta_id');
                            if ($tipoContaId) {
                                $tipoConta = TipoConta::find($tipoContaId);
                                if ($tipoConta && !$tipoConta->permite_agrupamento && is_array($value) && count($value) > 1) {
                                    $fail('Este tipo de conta não permite agrupamento. Selecione apenas um usuário.');
                                }
                            }
                        },
                    ])
                    ->helperText(fn (Get $get): string => $get('tipo_conta_id')
                        ? (TipoConta::find($get('tipo_conta_id'))?->permite_agrupamento
                            ? 'Vários usuários podem acessar esta conta.'
                            : 'Apenas um usuário pode acessar esta conta.')
                        : 'Selecione um tipo de conta primeiro.'),
                TextInput::make('nome')
                    ->required(),
                TextInput::make('saldo_atual')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('users.name')
                    ->label('Usuários')
                    ->searchable()
                    ->badge(),
                TextColumn::make('nome')
                    ->searchable(),
                TextColumn::make('tipoConta.nome')
                    ->label('Tipo')
                    ->badge()
                    ->searchable(),
                TextColumn::make('saldo_atual')
                    ->numeric()
                    ->sortable()
                    ->money('BRL'),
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
            'index' => ManageContas::route('/'),
        ];
    }
}
