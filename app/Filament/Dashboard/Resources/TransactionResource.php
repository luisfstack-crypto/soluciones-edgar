<?php

namespace App\Filament\Dashboard\Resources;

use App\Filament\Dashboard\Resources\TransactionResource\Pages;
use App\Filament\Dashboard\Resources\TransactionResource\RelationManagers;
use App\Models\Transaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Movimientos';
    protected static ?string $modelLabel = 'Transacción';
    protected static ?string $pluralModelLabel = 'Movimientos';
    protected static ?string $navigationGroup = 'Mi billetera';
    protected static ?string $slug = 'movements';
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
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->extraCellAttributes(['data-se-label' => 'Fecha'])->wrap()
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->extraCellAttributes(['data-se-label' => 'Tipo'])->wrap()
                    ->label('Tipo')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'deposit' => 'heroicon-m-arrow-down-circle',
                        'purchase' => 'heroicon-m-shopping-bag',
                        'refund' => 'heroicon-m-arrow-uturn-left',
                        'bono_promocion' => 'heroicon-m-gift',
                        default => 'heroicon-m-information-circle',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'deposit' => 'Depósito',
                        'purchase' => 'Pago',
                        'refund' => 'Reembolso',
                        'bono_promocion' => 'Bono promocional',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'deposit' => 'success',
                        'purchase' => 'danger',
                        'refund' => 'warning',
                        'bono_promocion' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('description')
                    ->extraCellAttributes(['data-se-label' => 'Descripción'])
                    ->label('Descripción')
                    ->wrap()
                    ->limit(50),
                Tables\Columns\TextColumn::make('amount')
                    ->extraCellAttributes(['data-se-label' => 'Monto'])->wrap()
                    ->label('Monto')
                    ->money('MXN', locale: 'es_MX')
                    ->fontFamily('mono')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->color(fn ($record) => $record->type === 'purchase' ? 'danger' : 'success')
                    ->weight('bold'),
            ])
            ->actions([])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
        ];
    }
}
