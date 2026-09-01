<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NfcePreviewResource\Pages;
use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use BackedEnum;
use Filament\Forms;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class NfcePreviewResource extends Resource
{
    protected static ?string $model = NfcePreview::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Importação';
    protected static ?string $pluralModelLabel = 'Importações';

    public static function getStatusOptions(): array
    {
        return [
            'pending' => 'Pendente',
            'processing' => 'Processando',
            'completed' => 'Concluída',
            'error' => 'Erro',
            'used' => 'Utilizada',
            'expired' => 'Expirada',
        ];
    }

    public static function getStatusColor(?string $status): string
    {
        return match ($status) {
            'completed' => 'success',
            'processing' => 'warning',
            'error' => 'danger',
            'used' => 'gray',
            'expired' => 'gray',
            default => 'gray',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('chave_acesso')
                    ->label('Chave de acesso')
                    ->maxLength(44),
                Forms\Components\TextInput::make('valor_total')
                    ->label('Valor total')
                    ->numeric(),
                Forms\Components\TextInput::make('forma_pagamento')
                    ->label('Forma de pagamento'),
                Forms\Components\TextInput::make('status')
                    ->label('Status'),
                Forms\Components\Textarea::make('error_message')
                    ->label('Mensagem de erro')
                    ->columnSpanFull(),
                Forms\Components\KeyValue::make('estabelecimento_json')
                    ->label('Estabelecimento'),
                Forms\Components\KeyValue::make('itens_json')
                    ->label('Itens'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('chave_acesso')
                    ->label('Chave')
                    ->limit(10)
                    ->searchable(),
                Tables\Columns\TextColumn::make('estabelecimento_json.nome')
                    ->label('Estabelecimento')
                    ->searchable(),
                Tables\Columns\TextColumn::make('valor_total')
                    ->label('Valor')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => self::getStatusColor($state))
                    ->formatStateUsing(fn (string $state) => self::getStatusOptions()[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn () => self::getStatusOptions()),
            ])
            ->actions([
                Action::make('reprocessar')
                    ->label('Reprocessar')
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->visible(fn (NfcePreview $record) => $record->status === 'error')
                    ->action(function (NfcePreview $record) {
                        $record->update(['status' => 'pending', 'error_message' => null]);
                        FetchNfceXmlJob::dispatch(
                            $record->user_id,
                            '',
                            $record->token,
                        );
                        Notification::make()
                            ->title('Reprocessamento iniciado')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label('Excluir'),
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
            'index' => Pages\ListNfcePreviews::route('/'),
            'edit' => Pages\EditNfcePreview::route('/{record}/edit'),
        ];
    }
}
