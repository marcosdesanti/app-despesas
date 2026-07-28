<?php

namespace App\Filament\Resources\TiposConta;

use App\Filament\Resources\TiposConta\Pages\ManageTipoContas;
use App\Models\TipoConta;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TipoContaResource extends Resource
{
    protected static ?string $model = TipoConta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Configurações';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('icone')
                    ->options(self::getIconesOpcoes())
                    ->searchable()
                    ->allowHtml()
                    ->nullable(),
                Toggle::make('permite_agrupamento')
                    ->label('Permite agrupamento')
                    ->helperText('Se ativo, a conta pode ser compartilhada por múltiplos usuários.'),
                Textarea::make('descricao'),
                Toggle::make('sistema')
                    ->disabled(fn (?TipoConta $record) => $record?->sistema ?? false)
                    ->visible(fn () => auth()->user()?->funcao === 'admin'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('icone')
                    ->label('')
                    ->icon(fn (?string $state): string => $state ? 'heroicon-o-'.$state : 'heroicon-o-question-mark-circle')
                    ->width('40px'),
                TextColumn::make('nome')
                    ->searchable(),
                TextColumn::make('slug')
                    ->badge()
                    ->searchable(),
                TextColumn::make('descricao')
                    ->limit(40)
                    ->toggleable(),
                IconColumn::make('sistema')
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->label('Sistema'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (TipoConta $record): bool => $record->sistema),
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
            'index' => ManageTipoContas::route('/'),
        ];
    }

    public static function getIconesOpcoes(): array
    {
        $groups = [
            'Finanças' => [
                'banknotes' => 'Banknotes',
                'credit-card' => 'Cartão de crédito',
                'chart-bar' => 'Gráfico barras',
                'chart-pie' => 'Gráfico pizza',
                'wallet' => 'Carteira',
                'currency-dollar' => 'Dólar',
                'scale' => 'Balança',
                'arrow-trending-up' => 'Tendência alta',
                'arrow-trending-down' => 'Tendência baixa',
            ],
            'Geral' => [
                'users' => 'Família / Grupo',
                'user' => 'Pessoa',
                'home' => 'Casa',
                'building-storefront' => 'Prédio / Loja',
                'folder' => 'Pasta',
                'archive-box' => 'Arquivo',
                'shield-check' => 'Escudo (seguro)',
                'ellipsis-horizontal' => 'Mais opções',
                'code-bracket' => 'Código',
            ],
        ];

        $result = [];
        foreach ($groups as $group => $icons) {
            $options = [];
            foreach ($icons as $name => $label) {
                $svg = svg("heroicon-o-{$name}", 'w-5 h-5 inline-block mr-2 align-middle')->toHtml();
                $options[$name] = "{$svg}<span class='align-middle'>{$label}</span>";
            }
            $result[$group] = $options;
        }

        return $result;
    }
}
