<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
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
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Gestión de trámites';
    protected static ?string $modelLabel = 'Trámite';
    protected static ?string $pluralModelLabel = 'Gestión de trámites';
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Pedido')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('user_id')
                                    ->relationship('user', 'name')
                                    ->label('Usuario')
                                    ->required()
                                    ->searchable(),
                                Forms\Components\Select::make('service_id')
                                    ->relationship('service', 'name')
                                    ->label('Servicio')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (Forms\Set $set) => $set('input_data', [])),
                            ]),
                        
                        Forms\Components\Group::make()
                            ->schema(function (Forms\Get $get) {
                                $serviceId = $get('service_id');
                                if (! $serviceId) {
                                    return [];
                                }
                                $service = \App\Models\Service::find($serviceId);
                                if (! $service || ! $service->form_schema) {
                                     return [
                                        Forms\Components\TextInput::make('input_data.text')
                                            ->label('Detalles adicionales')
                                            ->required(),
                                    ];
                                }
                                
                                return collect($service->form_schema)->map(function ($field) use ($service) {
                                    if (($service->code ?? '') === 'recibo-cfe' && ($field['name'] ?? '') === 'cfe_number') {
                                        return Forms\Components\TextInput::make('input_data.cfe_number')
                                            ->label('Número de servicio (12 dígitos)')
                                            ->required()
                                            ->inputMode('numeric')
                                            ->regex('/^\d{12}$/')
                                            ->placeholder('123456789012')
                                            ->validationMessages([
                                                'regex' => 'El número de servicio debe tener exactamente 12 dígitos.',
                                            ]);
                                    }

                                    if (($service->code ?? '') === 'recibo-cfe' && ($field['name'] ?? '') === 'nombre_titular') {
                                        return Forms\Components\TextInput::make('input_data.nombre_titular')
                                            ->label($field['label'] ?? 'Nombre del titular')
                                            ->required()
                                            ->maxLength(150)
                                            ->placeholder('Ej. PEREZ LOPEZ JUAN')
                                            ->helperText($field['helperText'] ?? $field['helper_text'] ?? null)
                                            ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtoupper(trim($state)));
                                    }

                                    if (($service->code ?? '') === 'recibo-cfe' && ($field['name'] ?? '') === 'total_pagar') {
                                        return Forms\Components\TextInput::make('input_data.total_pagar')
                                            ->label($field['label'] ?? 'Total a pagar')
                                            ->required()
                                            ->regex('/^\d+$/')
                                            ->gt(0)
                                            ->placeholder('1250')
                                            ->helperText($field['helperText'] ?? $field['helper_text'] ?? null)
                                            ->validationMessages([
                                                'regex' => 'El total a pagar debe ser un entero positivo, sin centavos.',
                                                'gt' => 'El total a pagar debe ser mayor que cero.',
                                            ]);
                                    }

                                    $input = Forms\Components\TextInput::make("input_data.{$field['name']}")
                                        ->label($field['label'])
                                        ->required($field['required'] ?? false);

                                    if (!empty($field['numeric'])) {
                                        $input->numeric();
                                    }

                                    if (!empty($field['rules'])) {
                                        $input->rules($field['rules']);
                                    }

                                    if (!empty($field['validationMessages'])) {
                                        $input->validationMessages($field['validationMessages']);
                                    }

                                    if (isset($field['regex'])) {
                                        $input->regex($field['regex']);
                                    }

                                    return $input;
                                })->toArray();
                            }),
                    ]),

                Forms\Components\Section::make('Estado y Entrega')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->disabled(fn (?Order $record): bool => $record?->isTerminal() ?? false)
                            ->options([
                                'pending' => 'Pendiente',
                                'processing' => 'En proceso',
                                'completed' => 'Completado',
                                'rejected' => 'Rechazado',
                            ])
                            ->required()
                            ->default('pending')
                            ->native(false),
                        Forms\Components\FileUpload::make('result_file_path')
                            ->label('Archivo Resultado (PDF)')
                            ->disk('s3')
                            ->directory('order-results')
                            ->acceptedFileTypes(['application/pdf'])
                            ->downloadable()
                            ->openable(),
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Notas del Admin')
                            ->columnSpanFull(),
                    ]),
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
                    ]),

                // ── Section 2: Order details (2 columns) ─────────────────────
                Section::make('Información del Pedido')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('service.name')
                            ->label('SERVICIO'),

                        TextEntry::make('price_at_purchase')
                            ->label('PRECIO')
                            ->money('MXN', locale: 'es_MX')
                            ->fontFamily('mono')
                            ->alignEnd(),

                        TextEntry::make('user.name')
                            ->label('USUARIO'),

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
                            ->label('TIEMPO')
                            ->columnSpanFull(),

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

                        TextEntry::make('admin_notes')
                            ->label('NOTAS DEL ADMIN')
                            ->columnSpanFull()
                            ->visible(fn ($record) => $record && $record->admin_notes),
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
                Tables\Columns\TextColumn::make('user.name')
                    ->extraCellAttributes(['data-se-label' => 'Usuario'])->wrap()
                    ->label('Usuario')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('service.name')
                    ->extraCellAttributes(['data-se-label' => 'Servicio'])->wrap()
                    ->label('Servicio')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_at_purchase')
                    ->extraCellAttributes(['data-se-label' => 'Costo'])->wrap()
                    ->label('Costo')
                    ->money('MXN', locale: 'es_MX')
                    ->fontFamily('mono')
                    ->alignEnd()
                    ->sortable(),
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
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->extraCellAttributes(['data-se-label' => 'Fecha'])->wrap()
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('elapsed_time_formatted')
                    ->extraCellAttributes(['data-se-label' => 'Tiempo'])->wrap()
                    ->label('Tiempo')
                    ->sortable(false),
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
                    ->exporter(\App\Filament\Exports\AdminOrderExporter::class)
                    ->label('Exportar Reporte')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->formats([
                        \Filament\Actions\Exports\Enums\ExportFormat::Xlsx,
                        \Filament\Actions\Exports\Enums\ExportFormat::Csv,
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'processing' => 'En proceso',
                        'completed' => 'Completado',
                        'rejected' => 'Rechazado',
                    ]),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                // ── Detalle ───────────────────────────────────────────────────
                ViewAction::make('view')
                    ->label('Detalle')
                    ->color('gray')
                    ->modalHeading('Detalle de Orden'),

                Tables\Actions\EditAction::make(),

                // ── Descargar ─────────────────────────────────────────────────
                Action::make('download')
                    ->label('Descargar PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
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

                // ── Upload result (not-completed only) ──────────────────────
                Tables\Actions\Action::make('upload_result')
                    ->label('Subir Resultado')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->form([
                        FileUpload::make('result_file_path')
                            ->label('Archivo PDF')
                            ->required()
                            ->disk('s3')
                            ->directory('order-results')
                            ->acceptedFileTypes(['application/pdf']),
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Notas'),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $record->update([
                            'result_file_path' => $data['result_file_path'],
                            'admin_notes'      => $data['admin_notes'] ?? $record->admin_notes,
                            'status'           => 'completed',
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->title('Trámite completado')
                            ->body('El archivo se guardó y el correo se enviará automáticamente.')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Order $record) => ! $record->isTerminal()),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');

    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes();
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
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
