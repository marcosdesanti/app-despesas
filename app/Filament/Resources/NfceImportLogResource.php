<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NfceImportLogResource\Pages;
use App\Models\NfceImportLog;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\View;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class NfceImportLogResource extends Resource
{
    protected static ?string $model = NfceImportLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 6;

    protected static ?string $pluralLabel = 'Logs de Importação';

    protected static ?string $label = 'Log de Importação';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Requisição')
                    ->schema([
                        TextInput::make('url')
                            ->label('URL')
                            ->disabled(),
                        DateTimePicker::make('created_at')
                            ->label('Data')
                            ->displayFormat('d/m/Y H:i:s')
                            ->disabled(),
                    ])
                    ->columns(2),
                Section::make('Processamento')
                    ->schema([
                        TextInput::make('status')
                            ->label('Status')
                            ->disabled(),
                        TextInput::make('duration_ms')
                            ->label('Duração (ms)')
                            ->disabled(),
                        Textarea::make('error_message')
                            ->label('Erro')
                            ->disabled()
                            ->visible(fn (?NfceImportLog $record) => $record && $record->error_message),
                    ])
                    ->columns(3),
                Section::make('Linhas do Log')
                    ->schema([
                        View::make('filament.resources.nfce-import-log-lines'),
                    ]),
                Section::make('JSON Retornado')
                    ->schema([
                        Textarea::make('response_data')
                            ->label('Dados extraídos')
                            ->disabled()
                            ->formatStateUsing(fn (?array $state): string => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))
                            ->rows(30)
                            ->visible(fn (?NfceImportLog $record) => $record && $record->response_data),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data')
                    ->date('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->limit(60)
                    ->searchable()
                    ->copyable()
                    ->copyMessage('URL copiada'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'error' => 'danger',
                        'processing' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('duration_ms')
                    ->label('Duração')
                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state / 1000, 1) . 's' : '-'),
                Tables\Columns\TextColumn::make('error_message')
                    ->label('Erro')
                    ->limit(40)
                    ->visible(fn ($record) => $record?->error_message),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'processing' => 'Processando',
                        'completed' => 'Concluído',
                        'error' => 'Erro',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNfceImportLogs::route('/'),
            'view' => Pages\ViewNfceImportLog::route('/{record}'),
        ];
    }
}
