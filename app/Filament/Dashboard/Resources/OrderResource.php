<?php

namespace App\Filament\Dashboard\Resources;

use App\Filament\Dashboard\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Mis trámites';
    protected static ?string $modelLabel = 'Trámite';
    protected static ?string $pluralModelLabel = 'Mis trámites';
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function canCreate(): bool
    {
        return false;
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                 Forms\Components\Section::make('Detalles del Pedido')
                    ->schema([
                        Forms\Components\TextInput::make('service.name')
                            ->label('Servicio')
                            ->disabled(),
                        Forms\Components\TextInput::make('status')
                            ->label('Estado')
                            ->disabled()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending' => 'Pendiente',
                                'processing' => 'En proceso',
                                'completed' => 'Completado',
                                'rejected' => 'Rechazado',
                                default => $state,
                            }),
                        Forms\Components\Textarea::make('client_notes')
                            ->label('Nota del trámite')
                            ->rows(4)
                            ->disabled()
                            ->visible(fn (?Order $record): bool => filled($record?->client_notes)),
                    ])
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                // ── Section 1: Status badge ───────────────────────────────────
                Section::make()
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->icon(fn (string $state): string => match ($state) {
                                'pending' => 'heroicon-m-clock',
                                'processing' => 'heroicon-m-arrow-path',
                                'completed', 'approved' => 'heroicon-m-check-circle',
                                'rejected' => 'heroicon-m-x-circle',
                                default => 'heroicon-m-information-circle',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'pending'    => 'gray',
                                'processing' => 'info',
                                'completed'  => 'success',
                                'rejected'   => 'danger',
                                default      => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'pending'    => 'Pendiente',
                                'processing' => 'En proceso',
                                'completed'  => 'Completado',
                                'rejected'   => 'Rechazado',
                                default      => $state,
                            }),
                        TextEntry::make('client_notes')
                            ->label(fn (Order $record): string => $record->status === 'rejected' ? 'Motivo del rechazo' : 'Nota del trámite')
                            ->visible(fn (?Order $record): bool => filled($record?->client_notes)),
                    ]),

                // ── Section 2: Order details ──────────────────────────────────
                Section::make('Información del Pedido')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('service.name')
                            ->label('SERVICIO'),

                        TextEntry::make('price_at_purchase')
                            ->label('PRECIO')
                            ->money('MXN', locale: 'es_MX')
                            ->fontFamily('mono')
                            ->alignEnd()
                            ->extraAttributes(['class' => 'tabular-nums']),

                        TextEntry::make('created_at')
                            ->label('FECHA DE PEDIDO')
                            ->formatStateUsing(
                                fn ($state) => $state
                                    ? \Carbon\Carbon::parse($state)->locale('es')->translatedFormat('d \d\e F \d\e Y \a \l\a\s h:i a')
                                    : '—'
                            ),

                        TextEntry::make('updated_at')
                            ->label('FECHA DE ENTREGA')
                            ->formatStateUsing(
                                fn ($state) => $state
                                    ? \Carbon\Carbon::parse($state)->locale('es')->translatedFormat('d \d\e F \d\e Y \a \l\a\s h:i a')
                                    : '—'
                            )
                            ->visible(fn ($record) => $record && $record->status === 'completed'),

                        TextEntry::make('elapsed_time_formatted')
                            ->label('TIEMPO'),

                        TextEntry::make('input_data')
                            ->label(fn ($record) => ($record?->service?->code === 'recibo-cfe')
                                ? 'NÚMERO DE SERVICIO CFE'
                                : 'DATOS ADICIONALES'
                            )
                            ->columnSpanFull()
                            ->formatStateUsing(function ($state) {
                                if (empty($state)) {
                                    return new HtmlString('<span class="text-gray-400 italic">Sin datos</span>');
                                }
                                $data = is_array($state) ? $state : (json_decode($state, true) ?? []);
                                $rows = collect($data)
                                    ->map(fn ($value, $key) =>
                                        '<div class="flex gap-2">'
                                        . '<span class="font-semibold capitalize text-gray-600 dark:text-gray-300">' . e(str_replace('_', ' ', $key)) . ':</span>'
                                        . '<span class="text-gray-800 dark:text-white">' . e($value) . '</span>'
                                        . '</div>'
                                    )
                                    ->implode('');
                                return new HtmlString('<div class="space-y-1">' . $rows . '</div>');
                            }),
                    ]),

                // ── Section 3: Document banner (completed only) ───────────────
                Section::make()
                    ->schema([
                        TextEntry::make('result_file_path')
                            ->hiddenLabel()
                            ->formatStateUsing(function ($state, $record) {
                                return new HtmlString('
                                    <div class="flex items-center gap-4 rounded-xl border border-green-200 bg-green-50 px-5 py-4 dark:border-green-800 dark:bg-green-950/30">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-green-100 dark:bg-green-900">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6 text-green-600 dark:text-green-400">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-green-800 dark:text-green-200">Documento disponible</p>
                                            <p class="text-xs text-green-600 dark:text-green-400">Puedes descargarlo desde el botón \'Descargar\'</p>
                                        </div>
                                    </div>
                                ');
                            }),
                    ])
                    ->visible(fn ($record) => $record && $record->status === 'completed' && $record->result_file_path),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->extraCellAttributes(['data-se-label' => 'ID'])->wrap()
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('service.name')
                    ->extraCellAttributes(['data-se-label' => 'Servicio'])->wrap()
                    ->label('Servicio')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('price_at_purchase')
                    ->extraCellAttributes(['data-se-label' => 'Costo'])->wrap()
                    ->label('Costo')
                    ->money('MXN', locale: 'es_MX')
                    ->fontFamily('mono')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums']),
                Tables\Columns\TextColumn::make('status')
                    ->extraCellAttributes(['data-se-label' => 'Estado'])->wrap()
                    ->label('Estado')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'pending' => 'heroicon-m-clock',
                        'processing' => 'heroicon-m-arrow-path',
                        'completed', 'approved' => 'heroicon-m-check-circle',
                        'rejected' => 'heroicon-m-x-circle',
                        default => 'heroicon-m-information-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'processing' => 'info',
                        'completed' => 'success',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'processing' => 'En proceso',
                        'completed' => 'Completado',
                        'rejected' => 'Rechazado',
                        default => $state,
                    })
                    ->description(fn (Order $record): ?string => $record->client_notes),
                Tables\Columns\ViewColumn::make('processing_timer')
                    ->extraCellAttributes(['data-se-label' => 'Tiempo'])
                    ->label('Tiempo')
                    ->view('filament.dashboard.columns.order-timer'),
                Tables\Columns\TextColumn::make('created_at')
                    ->extraCellAttributes(['data-se-label' => 'Fecha'])->wrap()
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
            ])
            ->poll('60s')
            ->headerActions([
                Tables\Actions\Action::make('refresh')
                    ->label('Actualizar')
                    ->icon('heroicon-o-arrow-path')
                    ->action(fn () => \Filament\Notifications\Notification::make()
                        ->title('Actualizado')
                        ->success()
                        ->send()),
                Tables\Actions\ExportAction::make()
                    ->exporter(\App\Filament\Exports\OrderExporter::class)
                    ->label('Exportar mis trámites')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->formats([
                        \Filament\Actions\Exports\Enums\ExportFormat::Xlsx,
                        \Filament\Actions\Exports\Enums\ExportFormat::Csv,
                    ]),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                // ── Detalle ───────────────────────────────────────────────────
                ViewAction::make('view')
                    ->label('Detalle')
                    ->color('gray')
                    ->mutateRecordDataUsing(function (array $data, Order $record): array {
                        unset($data['admin_notes']);
                        $data['client_notes'] = $record->client_notes;

                        return $data;
                    })
                    ->modalHeading('Detalle de Orden'),

                // ── Descargar ─────────────────────────────────────────────────
                Action::make('download')
                    ->label('Descargar')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (Order $record) => $record->document_url)
                    ->openUrlInNewTab()
                    ->visible(fn (Order $record) => $record->status === 'completed' && $record->result_file_path),

                // ── Compartir ─────────────────────────────────────────────────
                Tables\Actions\Action::make('share')
                    ->label('Compartir por WhatsApp')
                    ->icon('heroicon-o-share')
                    ->color('success')
                    ->url(fn (Order $record) => 'https://wa.me/?text=' . urlencode(
                        'Aquí tienes tu documento: ' . $record->document_url
                    ))
                    ->openUrlInNewTab()
                    ->visible(fn (Order $record): bool =>
                        $record->status === 'completed' && !empty($record->document_url)
                    ),

                // ── Admin shortcut ────────────────────────────────────────────
                Action::make('manage')
                    ->label('Administrar')
                    ->icon('heroicon-m-pencil-square')
                    ->color('gray')
                    ->url(fn (Order $record) => "/admin/orders/{$record->id}/edit")
                    ->visible(fn () => auth()->user()->is_admin),
                ]),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
        ];
    }
}
