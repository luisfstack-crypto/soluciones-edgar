<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Models\Service;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationLabel = 'Catálogo de servicios';
    protected static ?string $modelLabel = 'Servicio';
    protected static ?string $pluralModelLabel = 'Servicios';
    protected static ?string $navigationGroup = 'Operaciones';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Principal')
                    ->description('Detalles básicos del servicio')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('code')
                                    ->label('Código')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('name')
                                    ->label('Nombre del Servicio')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Select::make('category_id')
                                    ->label('Categoría / Etiqueta')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->label('Nombre')
                                            ->required(),
                                        Forms\Components\Textarea::make('description')
                                            ->label('Descripción'),
                                    ]),
                                Forms\Components\TextInput::make('service_type')
                                    ->label('Tipo de Servicio Interno (Legacy)')
                                    ->maxLength(255),
                            ]),
                        Forms\Components\Textarea::make('description')
                            ->label('Descripción')
                            ->rows(3)
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Precios y Tiempos')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Precio al Público')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Set $set) => $set('confirm_losses', false))
                                    ->minValue(0)
                                    ->required()
                                    ->numeric()
                                    ->prefix('$'),
                                Forms\Components\TextInput::make('suggested_price')
                                    ->label('Precio sugerido de venta')
                                    ->numeric()
                                    ->prefix('$'),
                                Forms\Components\TextInput::make('cost')
                                    ->label('Costo DocMX')
                                    ->helperText('Deja en cero si el costo aún no está definido.')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Set $set) => $set('confirm_losses', false))
                                    ->minValue(0)
                                    ->required()
                                    ->numeric()
                                    ->prefix('$'),
                                Forms\Components\TextInput::make('processing_time')
                                    ->label('Tiempo de Procesamiento')
                                    ->placeholder('Ej: 1-2 horas')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('active_schedule')
                                    ->label('Horario Activo')
                                    ->default('8:00 AM a 8:00 PM')
                                    ->required()
                                    ->maxLength(255),
                            ]),
                    ]),

                Forms\Components\Section::make('Precios por nivel de tarifa')
                    ->description('Configura una excepción por nivel o hereda su descuento base.')
                    ->visible(fn (?Service $record): bool => $record !== null)
                    ->schema(fn (): array => Pages\EditService::tierPriceFields()),

                Forms\Components\Section::make('Confirmación de precios')
                    ->schema(static::lossConfirmationFields())
                    ->visible(fn (Forms\Get $get) => self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []) !== []),

                Forms\Components\Section::make('Horario de Disponibilidad')
                    ->schema([
                        Forms\Components\Toggle::make('has_schedule')
                            ->label('Limitar disponibilidad por horario')
                            ->default(false)
                            ->live(),
                        Forms\Components\CheckboxList::make('schedule_days')
                            ->label('Días disponibles')
                            ->options([
                                1 => 'Lunes',
                                2 => 'Martes',
                                3 => 'Miércoles',
                                4 => 'Jueves',
                                5 => 'Viernes',
                                6 => 'Sábado',
                                7 => 'Domingo',
                            ])
                            ->columns(4)
                            ->required(fn (Forms\Get $get): bool => (bool) $get('has_schedule'))
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('has_schedule')),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TimePicker::make('schedule_start')
                                    ->label('Hora de inicio')
                                    ->seconds(false)
                                    ->required(fn (Forms\Get $get): bool => (bool) $get('has_schedule')),
                                Forms\Components\TimePicker::make('schedule_end')
                                    ->label('Hora de fin')
                                    ->seconds(false)
                                    ->after('schedule_start')
                                    ->required(fn (Forms\Get $get): bool => (bool) $get('has_schedule')),
                            ])
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('has_schedule')),
                    ]),

                Forms\Components\Section::make('Mantenimiento')
                    ->schema([
                        Forms\Components\Toggle::make('is_maintenance')
                            ->label('En mantenimiento')
                            ->live(),
                        Forms\Components\TextInput::make('maintenance_message')
                            ->label('Mensaje de mantenimiento (opcional)')
                            ->placeholder('Ej. Volvemos mañana a las 9:00')
                            ->maxLength(255)
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('is_maintenance')),
                    ]),

                Forms\Components\Section::make('Multimedia y Estado')
                    ->schema([
                        Forms\Components\FileUpload::make('image_path')
                            ->label('Imagen del Servicio')
                            ->image()
                            ->directory('services')
                            ->disk(config('filesystems.default')) 
                            ->visibility('public')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Campos Personalizados (Formulario)')
                    ->description('Agrega campos extra que el usuario debe llenar al solicitar este servicio.')
                    ->schema([
                        Forms\Components\Repeater::make('form_schema')
                            ->label('Configuración de Campos Extra')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Identificador (sin espacios)')
                                    ->required()
                                    ->regex('/^[A-Za-z0-9_]+$/')
                                    ->rules(['alpha_dash']),
                                Forms\Components\TextInput::make('label')
                                    ->label('Etiqueta (visible al usuario)')
                                    ->required(),
                                Forms\Components\Toggle::make('required')
                                    ->label('¿Obligatorio?')
                                    ->default(true),
                                Forms\Components\Select::make('type')
                                    ->label('Tipo de campo')
                                    ->options([
                                        'text' => 'Texto corto',
                                        'textarea' => 'Texto largo',
                                        'number' => 'Número',
                                        'date' => 'Fecha',
                                        'select' => 'Lista de opciones (Desplegable)',
                                    ])
                                    ->default('text')
                                    ->live()
                                    ->required(),
                                Forms\Components\Select::make('options_source')
                                    ->label('Origen de las opciones')
                                    ->options([
                                        'custom' => 'Escribir opciones manualmente',
                                        'estados_mexico' => 'Catálogo: Estados de México (32 estados)',
                                    ])
                                    ->default('custom')
                                    ->live()
                                    ->visible(fn (Forms\Get $get): bool => $get('type') === 'select'),
                                Forms\Components\TagsInput::make('options')
                                    ->label('Opciones de la lista')
                                    ->placeholder('Escribe una opción y presiona Enter')
                                    ->visible(fn (Forms\Get $get): bool => $get('type') === 'select' && $get('options_source') === 'custom')
                                    ->required(fn (Forms\Get $get): bool => $get('type') === 'select' && $get('options_source') === 'custom'),
                                Forms\Components\Toggle::make('searchable')
                                    ->label('¿Permitir búsqueda en la lista?')
                                    ->default(true)
                                    ->visible(fn (Forms\Get $get): bool => $get('type') === 'select'),
                                Forms\Components\Select::make('autofill')
                                    ->label('Autollenado automático (Opcional)')
                                    ->options([
                                        'user_name' => 'Nombre del usuario logueado',
                                        'user_email' => 'Correo del usuario logueado',
                                        'user_phone' => 'Teléfono del usuario (si existe)',
                                    ])
                                    ->nullable()
                                    ->placeholder('Sin autollenado'),
                                Forms\Components\TextInput::make('placeholder')
                                    ->label('Texto de ayuda / Placeholder')
                                    ->nullable(),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel('Agregar Campo Personalizado')
                    ]),
            ]);
    }

    public static function lossConfirmationFields(): array
    {
        $fields = [];
        $fields[] = \Filament\Forms\Components\Placeholder::make('loss_summary')
            ->label('Precios por debajo del costo')
            ->content(function (\Filament\Forms\Get $get) {
                $losses = self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []);
                return new \Illuminate\Support\HtmlString('<ul class="list-disc pl-5 text-danger-600">'.implode('', array_map(
                    fn (string $loss) => '<li>'.e($loss).'</li>', $losses
                )).'</ul>');
            })
            ->visible(fn (\Filament\Forms\Get $get) => self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []) !== []);
        $fields[] = \Filament\Forms\Components\Checkbox::make('confirm_losses')
            ->label('Confirmo que deseo guardar todos los precios con pérdida indicados.')
            ->visible(fn (\Filament\Forms\Get $get) => self::losses($get('name') ?? 'Servicio', (float) $get('price'), (float) $get('cost'), $get('tier_prices') ?? []) !== [])
            ->default(false);
        return $fields;
    }

    public static function losses(string $name, float $public, float $cost, array $prices): array
    {
        if ($cost === 0.0) {
            return [];
        }
        $pricing = app(\App\Services\PricingService::class);
        $losses = [];
        if ($public < $cost) {
            $losses[] = $pricing->lossDescription($name.' (Público)', $public, $cost);
        }
        $service = new \App\Models\Service(['price' => $public, 'cost' => $cost]);
        foreach (\App\Models\PricingTier::all() as $tier) {
            $entry = $prices[$tier->id] ?? ['mode' => 'inherit'];
            $price = $pricing->calculate($service, $tier, $entry['mode'] ?? 'inherit', is_numeric($entry['value'] ?? null) ? (float) $entry['value'] : null)['final_price'];
            if ((float) $price < $cost) {
                $losses[] = $pricing->lossDescription($name.' ('.$tier->name.')', (float) $price, $cost);
            }
        }

        return $losses;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\TextColumn::make('code')->wrap()
                        ->weight(FontWeight::Bold)
                        ->color('primary')
                        ->size(Tables\Columns\TextColumn\TextColumnSize::Medium)
                        ->searchable(),
                    Tables\Columns\TextColumn::make('name')->wrap()
                        ->weight(FontWeight::Bold)
                        ->size(Tables\Columns\TextColumn\TextColumnSize::Large)
                        ->searchable(),
                    Tables\Columns\TextColumn::make('is_maintenance')->wrap()
                        ->label('Disponibilidad')
                        ->formatStateUsing(fn (bool $state): string => $state ? 'En mantenimiento' : 'Disponible')
                        ->badge()
                        ->icon(fn (bool $state): string => $state ? 'heroicon-m-wrench-screwdriver' : 'heroicon-m-check-circle')
                        ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                    Tables\Columns\TextColumn::make('category.name')->wrap()
                        ->label('Categoría / Etiqueta')
                        ->badge()
                        ->color('info'),
                    Tables\Columns\TextColumn::make('description')->wrap()
                        ->color('gray')
                        ->limit(100),

                    Tables\Columns\TextColumn::make('active_schedule')->wrap()
                        ->formatStateUsing(fn ($state) => "Horario: " . $state)
                        ->icon('heroicon-m-clock')
                        ->color('warning')
                        ->size(Tables\Columns\TextColumn\TextColumnSize::Small),

                    Tables\Columns\TextColumn::make('processing_time')->wrap()
                         ->prefix('Tiempo estimado: ')
                         ->color('gray')
                         ->size(Tables\Columns\TextColumn\TextColumnSize::Small),

                    Tables\Columns\TextColumn::make('pending')->wrap()
                         ->counts('orders', fn (Builder $query) => $query->whereIn('status', ['pending', 'processing']))
                         ->label('Atención Requerida')
                         ->badge()
                         ->icon(fn ($state) => $state > 0 ? 'heroicon-m-bell-alert' : 'heroicon-m-check-circle')
                         ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                         ->formatStateUsing(fn ($state) => $state > 0 ? "{$state} Pendientes" : "Sin pendientes")
                         ->extraAttributes(fn ($state) => $state > 0 ? ['class' => 'font-bold'] : []),

                    Tables\Columns\TextColumn::make('price')->wrap()
                        ->money('MXN', locale: 'es_MX')
                        ->fontFamily('mono')
                        ->alignEnd()
                        ->weight(FontWeight::Bold)
                        ->color('success')
                        ->size(Tables\Columns\TextColumn\TextColumnSize::Large),
                    Tables\Columns\TextColumn::make('suggested_price')->wrap()
                        ->label('Venta al público')
                        ->money('MXN', locale: 'es_MX')
                        ->fontFamily('mono')
                        ->alignEnd()
                        ->badge()
                        ->color('warning')
                        ->prefix('Venta al público: ')
                        ->placeholder('Sin definir'),
                ])->space(3),
            ])
            ->groups([
                Tables\Grouping\Group::make('category.name')
                    ->label('Categoría')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false),
            ])
            ->defaultGroup('category.name')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_maintenance')
                    ->label('Mantenimiento')
                    ->trueLabel('Solo en mantenimiento')
                    ->falseLabel('Sin mantenimiento')
                    ->placeholder('Todos'),
            ])
            ->actions([
                Tables\Actions\Action::make('solicitar')
                    ->label('Solicitar')
                    ->button()
                    ->color('primary')
                    ->disabled(fn (Service $record): bool => ! $record->isAvailable())
                    ->url(fn (Service $record) => route('filament.dashboard.pages.buy-service', ['service' => $record->id]))
                    ->visible(fn (Service $record) => $record->is_active),
                    
                Tables\Actions\EditAction::make(),
            ])
            
            ->defaultPaginationPageOption(50)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}