<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DepositRequestResource\Pages;
use App\Models\DepositRequest;
use App\Services\RechargePromotionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DepositRequestResource extends Resource
{
    protected static ?string $model = DepositRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Solicitudes de saldo';
    protected static ?string $modelLabel = 'Solicitud de Depósito';
    protected static ?string $pluralModelLabel = 'Solicitudes de Depósito';
    protected static ?string $navigationGroup = 'Finanzas';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Instrucciones de Depósito')
                    ->description('Por favor lea atentamente antes de continuar.')
                    ->schema([
                        Forms\Components\Placeholder::make('instructions')
                            ->hiddenLabel()
                            ->content(new \Illuminate\Support\HtmlString('
                                <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-100/50 border border-gray-200 dark:border-gray-700 text-center">
                                    <h3 class="font-bold text-lg mb-4 text-gray-800 dark:text-gray-200">Datos de Transferencia</h3>
                                    <div class="flex justify-center">
                                        <img src="'.asset('images/pays.jpeg').'" alt="Instrucciones de Pago" class="mx-auto w-full max-w-2xl object-contain rounded-lg shadow-sm" />
                                    </div>
                                    <div class="mt-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded text-sm text-red-800 dark:text-red-400 font-medium">
                                        <strong>IMPORTANTE:</strong> Monto mínimo $300.00 MXN. Envío menor causará pérdida de saldo. Solo transferencias electrónicas.
                                    </div>
                                </div>
                            '))
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Detalles de la Transferencia')
                    ->schema([
                        Forms\Components\Hidden::make('user_id')
                            ->default(fn () => auth()->id()),
                        
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('bank_name')
                                    ->label('Banco Emisor')
                                    ->placeholder('Ej: BBVA, Santander')
                                    ->required()
                                    ->maxLength(255),
                                
                                Forms\Components\TextInput::make('tracking_key')
                                    ->label('Clave de Rastreo / Referencia')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255),
                            ]),

                        Forms\Components\TextInput::make('amount')
                            ->label('Monto Enviado')
                            ->prefix('$')
                            ->numeric()
                            ->minValue(300)
                            ->required()
                            ->helperText('Mínimo $300.00 MXN'),

                        Forms\Components\FileUpload::make('proof_image_path')
                            ->label('Comprobante de Pago (Captura)')
                            ->image()
                            ->directory('deposit-proofs')
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Notas del Administrador')
                            ->visible(fn () => auth()->user()->is_admin)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->extraCellAttributes(['data-se-label' => 'Usuario'])->wrap()
                    ->label('Usuario')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('bank_name')
                    ->extraCellAttributes(['data-se-label' => 'Banco'])->wrap()
                    ->label('Banco')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tracking_key')
                    ->extraCellAttributes(['data-se-label' => 'Rastreo'])->wrap()
                    ->label('Rastreo')
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->extraCellAttributes(['data-se-label' => 'Monto'])->wrap()
                    ->label('Monto')
                    ->money('MXN', locale: 'es_MX')
                    ->fontFamily('mono')
                    ->alignEnd()
                    ->sortable()
                    ->weight('bold')
                    ->color('success'),
                Tables\Columns\ImageColumn::make('proof_image_path')
                    ->extraCellAttributes(['data-se-label' => 'Comprobante'])
                    ->label('Comprobante')
                    ->height(50)
                    ->openUrlInNewTab(),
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
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'approved' => 'Aprobado',
                        'rejected' => 'Rechazado',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->extraCellAttributes(['data-se-label' => 'Fecha'])->wrap()
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pendiente',
                        'approved' => 'Aprobado',
                        'rejected' => 'Rechazado',
                    ]),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label('Aprobar y Abonar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('¿Aprobar Depósito?')
                        ->form([
                            Forms\Components\Hidden::make('quote'),
                            Forms\Components\Placeholder::make('breakdown')
                                ->hiddenLabel()
                                ->content(fn (Forms\Get $get) => app(RechargePromotionService::class)->breakdown(json_decode($get('quote') ?? '', true) ?? [
                                    'amount' => 0, 'bonus' => 0, 'total' => 0, 'promotion_name' => null,
                                ])),
                        ])
                        ->fillForm(fn (DepositRequest $record) => [
                            'quote' => json_encode(app(RechargePromotionService::class)->quote($record->user, (float) $record->amount)),
                        ])
                        ->modalDescription('Confirma el importe que se acreditará a la cuenta del usuario.')
                        ->visible(fn (DepositRequest $record) => $record->status === 'pending' && auth()->user()->is_admin)
                        ->action(function (DepositRequest $record, array $data) {
                            try {
                                $quote = app(RechargePromotionService::class)->approve($record, json_decode($data['quote'] ?? '', true) ?? []);
                            } catch (\DomainException $exception) {
                                Log::error('Deposit approval validation failed.', ['exception' => $exception]);

                                Notification::make()
                                    ->title('La promoción o el monto cambió. Revisa el saldo acreditado y confirma nuevamente.')
                                    ->warning()
                                    ->send();

                                return;
                            } catch (\Exception $exception) {
                                Log::error('Deposit approval failed.', ['exception' => $exception]);

                                Notification::make()
                                    ->title('No se pudo aprobar la recarga')
                                    ->body('Revisa el estado de la solicitud antes de volver a aprobarla.')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            if ($quote === null) {
                                Notification::make()->title('Esta solicitud ya fue procesada anteriormente.')->warning()->send();

                                return;
                            }

                            Notification::make()->title('Depósito Aprobado')
                                ->body(app(RechargePromotionService::class)->breakdown($quote))->success()->send();
                        }),

                    Tables\Actions\Action::make('reject')
                        ->label('Rechazar')
                        ->modalHeading('Confirmar rechazo de recarga')
                        ->modalSubmitActionLabel('Rechazar recarga')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->form([
                            Forms\Components\Textarea::make('reason')
                                ->label('Motivo del rechazo')
                                ->required(),
                        ])
                        ->visible(fn (DepositRequest $record) => $record->status === 'pending' && auth()->user()->is_admin)
                        ->action(function (DepositRequest $record, array $data) {
                            $rejected = DB::transaction(function () use ($record, $data) {
                                $deposit = DepositRequest::query()->lockForUpdate()->findOrFail($record->id);
                                if ($deposit->status !== 'pending') {
                                    return false;
                                }

                                return $deposit->update([
                                    'status' => 'rejected',
                                    'admin_notes' => $data['reason'],
                                ]);
                            });

                            if (! $rejected) {
                                Notification::make()->title('Esta solicitud ya fue procesada anteriormente.')->warning()->send();

                                return;
                            }

                            Notification::make()
                                ->title('Depósito Rechazado')
                                ->danger()
                                ->send();
                        }),

                    Tables\Actions\ViewAction::make(),
                ])->label('Acciones')->tooltip('Acciones')->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()->is_admin)
                        ->action(function (Collection $records) {
                            $deletedCount = 0;
                            foreach ($records as $record) {
                                if (app(RechargePromotionService::class)->deleteUnapproved($record)) {
                                    $deletedCount++;
                                }
                            }
                            
                            if ($deletedCount < $records->count()) {
                                Notification::make()
                                    ->title('Atención')
                                    ->body('Algunos registros no se borraron porque ya estaban Aprobados. Solo se eliminaron pendientes/rechazados.')
                                    ->warning()
                                    ->send();
                            } else {
                                Notification::make()->title('Registros eliminados')->success()->send();
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! auth()->user()->is_admin) {
            $query->where('user_id', auth()->id());
        } else {
             $query->withoutGlobalScopes();
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDepositRequests::route('/'),
            'create' => Pages\CreateDepositRequest::route('/create'),
            'edit' => Pages\EditDepositRequest::route('/{record}/edit'),
        ];
    }
}
