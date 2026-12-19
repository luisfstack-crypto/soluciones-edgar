<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Avisos y publicidad';
    protected static ?string $modelLabel = 'Aviso';
    protected static ?string $pluralModelLabel = 'Avisos y publicidad';
    protected static ?string $navigationGroup = 'Administración';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Título (Interno o Principal)')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('category')
                    ->label('Tipo de anuncio')
                    ->options(Banner::CATEGORIES)
                    ->required()
                    ->default('info'),
                Forms\Components\TextInput::make('priority')
                    ->label('Prioridad')
                    ->integer()
                    ->default(0)
                    ->required()
                    ->helperText('Dentro del mismo tipo, los valores mayores aparecen primero.'),
                Forms\Components\Toggle::make('requires_acknowledgement')
                    ->label('Requiere confirmación de lectura')
                    ->default(true)
                    ->helperText('Solicita confirmación al publicar o actualizar el aviso.'),
                Forms\Components\RichEditor::make('content')
                    ->label('Contenido del Aviso')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Activo (Visible para los usuarios)')
                    ->default(true),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Orden (Menor número = Más arriba)')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->extraCellAttributes(['data-se-label' => 'Título'])->wrap()
                    ->label('Título')
                    ->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->extraCellAttributes(['data-se-label' => 'Tipo de anuncio'])->wrap()
                    ->label('Tipo de anuncio')
                    ->getStateUsing(fn (Banner $record): string => $record->category)
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Banner::CATEGORIES[$state])
                    ->icon(fn (string $state): string => match ($state) {
                        'outage' => 'heroicon-m-exclamation-triangle',
                        'delay' => 'heroicon-m-clock',
                        'maintenance' => 'heroicon-m-wrench-screwdriver',
                        default => 'heroicon-m-information-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'outage' => 'danger',
                        'delay' => 'warning',
                        'maintenance' => 'gray',
                        default => 'info',
                    }),
                Tables\Columns\TextColumn::make('priority')
                    ->extraCellAttributes(['data-se-label' => 'Prioridad'])->wrap()
                    ->label('Prioridad')
                    ->sortable(),
                Tables\Columns\TextColumn::make('requires_acknowledgement')
                    ->extraCellAttributes(['data-se-label' => 'Lectura'])->wrap()
                    ->label('Lectura')
                    ->badge()
                    ->getStateUsing(fn (Banner $record): string => $record->requires_acknowledgement ? 'Obligatoria' : 'Opcional')
                    ->color(fn (string $state): string => $state === 'Obligatoria' ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('status')
                    ->extraCellAttributes(['data-se-label' => 'Estado'])->wrap()
                    ->label('Estado')
                    ->getStateUsing(fn (Banner $record): string => $record->is_active ? 'Activo' : 'Inactivo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Activo' ? 'success' : 'gray'),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->extraCellAttributes(['data-se-label' => 'Visible'])
                    ->label('Visible')
                    ->sortable(),
                Tables\Columns\TextInputColumn::make('sort_order')
                    ->extraCellAttributes(['data-se-label' => 'Orden'])
                    ->label('Orden')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->extraCellAttributes(['data-se-label' => 'Actualizado'])->wrap()
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->inAnnouncementOrder())
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Tipo de anuncio')
                    ->options(Banner::CATEGORIES)
                    ->query(function (Builder $query, array $data): Builder {
                        $category = $data['value'] ?? null;

                        if (!$category) {
                            return $query;
                        }

                        return $query->where(function (Builder $query) use ($category): void {
                            $query->where('category', $category)
                                ->orWhere(function (Builder $query) use ($category): void {
                                    $query->whereNull('category')->where(function (Builder $query) use ($category): void {
                                        match ($category) {
                                            'outage' => $query->where('type', 'danger'),
                                            'delay' => $query->where('type', 'warning'),
                                            'info' => $query->whereNotIn('type', ['danger', 'warning']),
                                            default => $query->whereRaw('1 = 0'),
                                        };
                                    });
                                });
                        });
                    }),
                Tables\Filters\TernaryFilter::make('requires_acknowledgement')
                    ->label('Confirmación de lectura'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }
}
