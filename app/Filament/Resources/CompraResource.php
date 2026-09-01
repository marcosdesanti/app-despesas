<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompraResource\Pages;
use App\Models\Compra;
use App\Models\NfceImportLog;
use App\Models\NfcePreview;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class CompraResource extends Resource
{
    protected static ?string $model = Compra::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Compra';
    protected static ?string $pluralModelLabel = 'Compras';
    protected static ?string $recordTitleAttribute = 'id';

    public static function getStatusOptions(): array
    {
        return [
            'rascunho' => 'Rascunho',
            'confirmada' => 'Confirmada',
            'bloqueada' => 'Bloqueada',
        ];
    }

    public static function getStatusColor(?string $status): string
    {
        return match ($status) {
            'confirmada' => 'success',
            'bloqueada' => 'danger',
            default => 'gray',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('estabelecimento_id')
                    ->label('Estabelecimento')
                    ->options(fn () => \App\Models\Estabelecimento::query()->get()->mapWithKeys(
                        fn (\App\Models\Estabelecimento $e) => [$e->id => $e->nome ?: $e->nome_fiscal],
                    ))
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('conta_id')
                    ->label('Conta')
                    ->options(fn () => \App\Models\Conta::pluck('nome', 'id'))
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(fn () => self::getStatusOptions())
                    ->default('rascunho')
                    ->required(),
                Forms\Components\Select::make('transacao_id')
                    ->label('Transação')
                    ->options(fn () => \App\Models\Transacao::pluck('descricao', 'id'))
                    ->searchable()
                    ->nullable(),
                Forms\Components\DatePicker::make('data_compra')
                    ->label('Data da compra')
                    ->displayFormat('d/m/Y')
                    ->required(),
                Forms\Components\TextInput::make('valor_total')
                    ->label('Valor total')
                    ->numeric()
                    ->step(0.01)
                    ->prefix('R$')
                    ->required(),
                Forms\Components\TextInput::make('chave_acesso_nfce')
                    ->label('Chave de acesso NFC-e')
                    ->maxLength(44),
                \Filament\Schemas\Components\Section::make('Itens')
                    ->schema([
                        \Filament\Schemas\Components\View::make('filament.resources.compra-items'),
                    ])
                    ->hidden(fn (?\App\Models\Compra $record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('estabelecimento.nome')
                    ->label('Estabelecimento')
                    ->searchable(),
                Tables\Columns\TextColumn::make('conta.nome')
                    ->label('Conta')
                    ->searchable(),
                Tables\Columns\TextColumn::make('data_compra')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('valor_total')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('itens_count')
                    ->label('Itens')
                    ->counts('itens'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => self::getStatusColor($state))
                    ->formatStateUsing(fn (string $state) => self::getStatusOptions()[$state] ?? $state),
                Tables\Columns\IconColumn::make('transacao_id')
                    ->label('Vinculado')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estabelecimento')
                    ->label('Estabelecimento')
                    ->relationship('estabelecimento', 'nome'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn () => self::getStatusOptions()),
            ])
            ->actions([
                EditAction::make()
                    ->label('Editar'),
                \Filament\Actions\Action::make('toggleBloqueio')
                    ->label(fn (Compra $record) => $record->status === 'bloqueada' ? 'Desbloquear' : 'Bloquear')
                    ->icon(fn (Compra $record) => $record->status === 'bloqueada' ? 'heroicon-m-lock-open' : 'heroicon-m-lock-closed')
                    ->color(fn (Compra $record) => $record->status === 'bloqueada' ? 'success' : 'warning')
                    ->action(function (Compra $record) {
                        $novoStatus = $record->status === 'bloqueada' ? 'confirmada' : 'bloqueada';
                        $record->update(['status' => $novoStatus]);
                        Notification::make()
                            ->title($novoStatus === 'bloqueada' ? 'Compra bloqueada' : 'Compra desbloqueada')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading(fn (Compra $record) => $record->status === 'bloqueada' ? 'Desbloquear compra?' : 'Bloquear compra?')
                    ->modalDescription('Esta ação pode ser desfeita alterando o status novamente.'),
                DeleteAction::make()
                    ->label('Excluir')
                    ->modalHeading('Excluir compra')
                    ->modalDescription('Tem certeza? Esta compra e todos os seus itens, transação e parcelas vinculadas serão excluídos permanentemente.')
                    ->action(function (Compra $record) {
                        $record->loadMissing('transacao.parcelas');
                        if ($record->transacao) {
                            $record->transacao->parcelas()->delete();
                            $record->transacao->delete();
                        }
                        $record->itens()->delete();
                        self::deleteRelatedImportData($record);
                        $record->delete();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (\Filament\Actions\DeleteBulkAction $action, \Illuminate\Database\Eloquent\Collection $records): void {
                            $records->each(function (Compra $record): void {
                                $record->loadMissing('transacao.parcelas');
                                if ($record->transacao) {
                                    $record->transacao->parcelas()->delete();
                                    $record->transacao->delete();
                                }
                                $record->itens()->delete();
                                self::deleteRelatedImportData($record);
                                $record->delete();
                            });
                        }),
                ]),
            ]);
    }

    public static function deleteRelatedImportData(Compra $compra): void
    {
        if (! $compra->chave_acesso_nfce) {
            return;
        }

        $tokens = NfcePreview::where('chave_acesso', $compra->chave_acesso_nfce)->pluck('token');
        NfcePreview::where('chave_acesso', $compra->chave_acesso_nfce)->delete();
        NfceImportLog::whereIn('token', $tokens)
            ->where('status', '!=', 'error')
            ->delete();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompras::route('/'),
            'create' => Pages\CreateCompra::route('/create'),
            'edit' => Pages\EditCompra::route('/{record}/edit'),
        ];
    }
}
