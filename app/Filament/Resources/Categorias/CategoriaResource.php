<?php

namespace App\Filament\Resources\Categorias;

use App\Filament\Resources\Categorias\Pages\ManageCategorias;
use App\Models\Categoria;
use App\Models\TipoCategoria;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CategoriaResource extends Resource
{
    protected static ?string $model = Categoria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';
    protected static ?int $navigationSort = 0;
    protected static ?string $navigationLabel = 'Plano de Contas';

    public static function getModelLabel(): string
    {
        return 'Plano de Contas';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Planos de Contas';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('parent')
            ->withCount('children')
            ->treeOrdered();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->required(),
                Select::make('tipo_categoria_id')
                    ->label('Tipo')
                    ->options(fn (): array => TipoCategoria::ordenados()->get()->pluck('nome', 'id')->toArray())
                    ->required(),
                Select::make('parent_id')
                    ->label('Categoria pai')
                    ->options(fn (?Categoria $record): array => Categoria::orderBy('parent_id')->orderBy('ordem')->orderBy('nome')
                        ->when($record, fn ($q) => $q
                            ->where('id', '!=', $record->id)
                            ->whereNotIn('id', $record->getDescendantIds())
                        )
                        ->get()
                        ->pluck('nome_com_nivel', 'id')
                        ->toArray()
                    )
                    ->nullable()
                    ->searchable(),
                Toggle::make('is_sintetica')
                    ->label('Sintética (categoria pai)')
                    ->disabled(fn (?Categoria $record) => $record?->children()->exists())
                    ->helperText(fn (?Categoria $record): string => $record && $record->children()->exists() ? 'Não pode ser alterada pois a categoria possui filhos.' : ''),
                Select::make('icone')
                    ->label('Ícone')
                    ->options(self::getIconesOpcoes())
                    ->searchable()
                    ->allowHtml()
                    ->nullable(),
                ColorPicker::make('cor')
                    ->label('Cor'),
                Toggle::make('protegida')
                    ->disabled(fn (?Categoria $record) => $record?->protegida ?? false)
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
                    ->searchable()
                    ->formatStateUsing(fn (Categoria $record): string => $record->nome_com_nivel),
                TextColumn::make('tipoCategoria.nome')
                    ->label('Tipo')
                    ->badge()
                    ->searchable(),
                IconColumn::make('is_sintetica')
                    ->label('Tipo')
                    ->boolean()
                    ->trueIcon('heroicon-o-folder')
                    ->falseIcon('heroicon-o-document')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->width('40px'),
                TextColumn::make('cor')
                    ->label('')
                    ->formatStateUsing(fn (?string $state): string => $state
                        ? "<span style='display:inline-block;width:12px;height:12px;border-radius:9999px;background-color:{$state}'></span>"
                        : '—'
                    )
                    ->html()
                    ->width('40px')
                    ->alignCenter()
                    ->tooltip(fn (?string $state): string => $state ?? 'sem cor'),
                IconColumn::make('protegida')
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-lock-open')
                    ->label('Protegida'),
                TextColumn::make('ordem')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('tipo_categoria_id')
                    ->label('Tipo')
                    ->options(fn (): array => TipoCategoria::ordenados()->get()->pluck('nome', 'id')->toArray()),
                SelectFilter::make('parent_id')
                    ->label('Categoria pai')
                    ->options(fn (): array => Categoria::orderBy('parent_id')->orderBy('ordem')->orderBy('nome')
                        ->get()
                        ->pluck('nome_com_nivel', 'id')
                        ->toArray()
                    )
                    ->searchable(),
                Filter::make('analitica')
                    ->label('Apenas analíticas')
                    ->query(fn (Builder $query) => $query->where('is_sintetica', false)),
            ])
            ->recordActions([
                EditAction::make()
                    ->hidden(fn (Categoria $record): bool => $record->protegida),
                DeleteAction::make()
                    ->hidden(fn (Categoria $record): bool => $record->protegida),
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
            'index' => ManageCategorias::route('/'),
        ];
    }

    public static function getIconesOpcoes(): array
    {
        $groups = [
            'Finanças' => [
                'banknotes' => 'Banknotes (dinheiro)',
                'currency-dollar' => 'Dólar',
                'credit-card' => 'Cartão de crédito',
                'receipt-percent' => 'Nota fiscal',
                'chart-bar' => 'Gráfico barras',
                'chart-pie' => 'Gráfico pizza',
                'arrow-trending-up' => 'Tendência alta',
                'arrow-trending-down' => 'Tendência baixa',
                'scale' => 'Balança',
                'presentation-chart-bar' => 'Apresentação',
            ],
            'Casa' => [
                'home' => 'Casa',
                'building-storefront' => 'Prédio / Loja',
                'bolt' => 'Raio (luz)',
                'cloud' => 'Nuvem (água)',
                'fire' => 'Fogo (gás)',
                'wifi' => 'WiFi',
                'wrench' => 'Chave inglesa',
                'paint-brush' => 'Pincel (pintura)',
                'light-bulb' => 'Lâmpada',
                'trash' => 'Lixo',
            ],
            'Família' => [
                'users' => 'Família / Grupo',
                'user' => 'Pessoa',
                'heart' => 'Coração (saúde)',
                'check-badge' => 'Verificado (saúde)',
                'plus-circle' => 'Plus (farmácia)',
                'shopping-cart' => 'Carrinho (mercado)',
                'shopping-bag' => 'Sacola',
                'cake' => 'Bolo (alimentação)',
                'book-open' => 'Livro (educação)',
                'academic-cap' => 'Capelo (educação)',
            ],
            'Transporte' => [
                'truck' => 'Caminhão',
                'map-pin' => 'Localização',
            ],
            'Lazer' => [
                'film' => 'Filme',
                'musical-note' => 'Música',
                'camera' => 'Câmera',
                'ticket' => 'Ingresso',
                'gift' => 'Presente',
                'star' => 'Estrela',
                'sparkles' => 'Destaque',
                'play' => 'Play',
                'photo' => 'Foto',
            ],
            'Pessoal' => [
                'tag' => 'Etiqueta (vestuário)',
                'scissors' => 'Tesoura (barbearia)',
                'phone' => 'Telefone',
                'device-phone-mobile' => 'Celular',
                'computer-desktop' => 'Computador',
                'wallet' => 'Carteira',
            ],
            'Geral' => [
                'document-text' => 'Documento',
                'clipboard-document' => 'Clipboard',
                'folder' => 'Pasta',
                'archive-box' => 'Arquivo',
                'shield-check' => 'Escudo (seguro)',
                'identification' => 'Identificação',
                'key' => 'Chave',
                'lock-closed' => 'Cadeado',
                'clock' => 'Relógio',
                'calendar' => 'Calendário',
                'flag' => 'Bandeira',
                'globe-alt' => 'Globo',
                'cog' => 'Engrenagem',
                'plus' => 'Adicionar',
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
