<?php

namespace App\Filament\Resources\Faturas;

use App\Enums\StatusFatura;
use App\Filament\Resources\Faturas\Pages\ManageFaturas;
use App\Models\Fatura;
use App\Services\FaturaService;
use BackedEnum;
use Filament\Actions\Action;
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

class FaturaResource extends Resource
{
    protected static ?string $model = Fatura::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('cartao_id')
                    ->relationship('cartao', 'nome')
                    ->required(),
                TextInput::make('mes')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(12),
                TextInput::make('ano')
                    ->required()
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2035),
                DatePicker::make('data_fechamento')
                    ->displayFormat('d/m/Y')
                    ->required(),
                DatePicker::make('data_vencimento')
                    ->displayFormat('d/m/Y')
                    ->required(),
                TextInput::make('valor_total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('valor_pago')
                    ->numeric()
                    ->default(0),
                DatePicker::make('data_pagamento')
                    ->displayFormat('d/m/Y'),
                Select::make('status')
                    ->options(StatusFatura::class)
                    ->default('aberta')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cartao.nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('ano')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('data_vencimento')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('valor_total')
                    ->numeric()
                    ->sortable()
                    ->money('BRL'),
                TextColumn::make('valor_pago')
                    ->numeric()
                    ->sortable()
                    ->money('BRL'),
                TextColumn::make('saldo_pendente')
                    ->numeric()
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (StatusFatura $state): string => match ($state->value) {
                        'aberta' => 'warning',
                        'paga' => 'success',
                        'parcial' => 'info',
                        default => 'gray',
                    })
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
                Action::make('pagar')
                    ->label('Registrar Pagamento')
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->requiresConfirmation()
                    ->form([
                        TextInput::make('valor_pago')
                            ->required()
                            ->numeric()
                            ->default(fn (Fatura $record): float => $record->saldo_pendente),
                        DatePicker::make('data_pagamento')
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->default(now()),
                    ])
                    ->action(function (Fatura $record, array $data): void {
                        app(FaturaService::class)
                            ->registrarPagamento($record, $data['valor_pago'], $data['data_pagamento']);
                    }),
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
            'index' => ManageFaturas::route('/'),
        ];
    }
}
