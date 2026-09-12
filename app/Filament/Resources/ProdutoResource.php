<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdutoResource\Pages;
use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions as ComponentsActions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProdutoResource extends Resource
{
    protected static ?string $model = Produto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('ean')
                    ->label('EAN')
                    ->maxLength(14)
                    ->unique(ignoreRecord: true),
                Forms\Components\FileUpload::make('imagem_arquivo')
                    ->label('Imagem (arquivo)')
                    ->disk('public')
                    ->directory('produtos')
                    ->image()
                    ->imagePreviewHeight(96)
                    ->maxSize(2048),
                Forms\Components\TextInput::make('imagem_url')
                    ->label('Imagem (URL)')
                    ->url()
                    ->maxLength(500),
                ComponentsActions::make([
                    Action::make('buscarImagem')
                        ->label('Buscar imagem pelo EAN')
                        ->disabled(fn (Get $get): bool => blank($get('ean')))
                        ->action(function (Get $get, Set $set): void {
                            $ean = trim((string) $get('ean'));
                            if ($ean === '') {
                                return;
                            }

                            $imagem = app(ProdutoImagemService::class)->resolverImagemPeloEan($ean);

                            $set('imagem_url', ProdutoImagemService::urlParaExibicao($imagem));

                            if ($imagem !== null) {
                                Notification::make()
                                    ->title('Imagem encontrada.')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Imagem não encontrada para este EAN. Use URL/upload.')
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
                Forms\Components\TextInput::make('codigo_interno'),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->nullable(),
                Forms\Components\Select::make('ultimo_estabelecimento_id')
                    ->label('Último estabelecimento')
                    ->relationship('ultimoEstabelecimento', 'nome')
                    ->nullable(),
                Forms\Components\TextInput::make('ultimo_preco')
                    ->label('Último preço')
                    ->numeric()
                    ->step(0.01),
                Forms\Components\DatePicker::make('ultima_compra_data')
                    ->label('Última compra')
                    ->displayFormat('d/m/Y'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('imagem')
                    ->label('Imagem')
                    ->size(40)
                    ->state(fn (Produto $record): ?string => ProdutoImagemService::urlParaExibicao($record->imagem)),
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ean')
                    ->label('EAN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
                Tables\Columns\TextColumn::make('ultimo_estabelecimento.nome')
                    ->label('Último estabelecimento'),
                Tables\Columns\TextColumn::make('ultimo_preco')
                    ->label('Último preço')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('ultima_compra_data')
                    ->label('Última compra')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->date('d/m/Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->relationship('categoria', 'nome'),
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
            'index' => Pages\ListProdutos::route('/'),
            'create' => Pages\CreateProduto::route('/create'),
            'edit' => Pages\EditProduto::route('/{record}/edit'),
        ];
    }
}