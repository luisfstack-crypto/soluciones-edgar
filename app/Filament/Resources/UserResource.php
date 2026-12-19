<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?string $modelLabel = 'Usuario';
    protected static ?string $pluralModelLabel = 'Catálogo de usuarios';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información Personal')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('password')
                        ->password()
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $context): bool => $context === 'create')
                        ->maxLength(255),
                    Forms\Components\DateTimePicker::make('email_verified_at')
                        ->label('Verificado el'),
                    Forms\Components\TextInput::make('phone')
                        ->label('Teléfono')
                        ->tel()
                        ->maxLength(20),
                ]),

                Forms\Components\Section::make('Información de Empresa')
                ->schema([
                    Forms\Components\Select::make('account_type')
                        ->label('Tipo de Cuenta')
                        ->options([
                            'personal' => 'Personal',
                            'company' => 'Empresa',
                        ])
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('company_name')
                        ->label('Nombre de la Empresa')
                        ->visible(fn (Forms\Get $get) => $get('account_type') === 'company'),
                    Forms\Components\Toggle::make('is_verified_company')
                        ->label('Empresa Verificada')
                        ->visible(fn (Forms\Get $get) => $get('account_type') === 'company'),
                ]),

                Forms\Components\Section::make('Sistema')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('pricing_tier_id')
                        ->label('Nivel de tarifa')
                        ->options(fn () => \App\Models\PricingTier::orderBy('sort_order')->pluck('name', 'id'))
                        ->default(fn () => \App\Models\PricingTier::where('is_default', true)->value('id'))
                        ->placeholder('Público (predeterminado)')
                        ->exists('pricing_tiers', 'id'),
                    Forms\Components\TextInput::make('balance')
                        ->label('Saldo')
                        ->prefix('$')
                        ->disabled()
                        ->dehydrated(false)
                        ->numeric()
                        ->default(0),
                    Forms\Components\Toggle::make('is_admin')
                        ->label('Es Administrador')
                        ->required(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->extraCellAttributes(['data-se-label' => 'Nombre'])->wrap()
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->extraCellAttributes(['data-se-label' => 'Correo'])->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->extraCellAttributes(['data-se-label' => 'Teléfono'])->wrap()
                    ->label('Teléfono')
                    ->searchable(),
                Tables\Columns\TextColumn::make('account_type')
                    ->extraCellAttributes(['data-se-label' => 'Tipo'])->wrap()
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'personal' => 'info',
                        'company' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'personal' => 'Personal',
                        'company' => 'Empresa',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_verified_company')
                    ->extraCellAttributes(['data-se-label' => 'Verificado'])
                    ->label('Verificado')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance')
                    ->extraCellAttributes(['data-se-label' => 'Saldo'])->wrap()
                    ->label('Saldo')
                    ->money('MXN', locale: 'es_MX')
                    ->fontFamily('mono')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->extraCellAttributes(['data-se-label' => 'Registrado'])->wrap()
                    ->label('Registrado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->extraCellAttributes(['data-se-label' => 'Actualizado'])->wrap()
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_admin')
                    ->extraCellAttributes(['data-se-label' => 'Administrador'])
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('adjustBalance')
                        ->label('Ajustar saldo')
                        ->icon('heroicon-o-banknotes')
                        ->modalHeading('Confirmar ajuste de saldo')
                        ->modalSubmitActionLabel('Confirmar ajuste')
                        ->authorize(fn (): bool => auth()->user()?->is_admin === true)
                        ->form([
                            Forms\Components\TextInput::make('amount')
                                ->label('Importe (+ abono / - cargo)')
                                ->numeric()
                                ->required()
                                ->step(0.01),
                            Forms\Components\TextInput::make('description')
                                ->label('Motivo')
                                ->required()
                                ->maxLength(200),
                        ])
                        ->action(function (User $record, array $data): void {
                            $record->adjustBalance((float) $data['amount'], 'Ajuste manual: ' . $data['description']);

                            \Filament\Notifications\Notification::make()
                                ->title('Saldo ajustado')
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\DeleteAction::make(),
                ])->label('Acciones')->tooltip('Acciones')->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }
}
