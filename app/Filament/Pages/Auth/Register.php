<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Register as BaseRegister;
use Filament\Forms\Components\Placeholder;
use Illuminate\Support\HtmlString;
use Filament\Forms\Form;

class Register extends BaseRegister
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Placeholder::make('warning')
                    ->hiddenLabel()
                    ->content(new HtmlString('
                        <div class="p-4 mb-4 text-sm text-yellow-800 border border-yellow-300 rounded-lg bg-yellow-50 dark:bg-gray-800 dark:text-yellow-300 dark:border-yellow-800" role="alert">
                            <div class="flex items-center">
                                <svg class="flex-shrink-0 inline w-4 h-4 me-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                                </svg>
                                <span class="sr-only">Información</span>
                                <div>
                                    <span class="font-medium">¡Atención!</span> Por favor, utiliza un <strong>correo electrónico real y activo</strong>. Tus documentos y resultados PDF se enviarán directamente a esta dirección una vez procesados.
                                </div>
                            </div>
                        </div>
                    ')),
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                \Filament\Forms\Components\TextInput::make('phone')
                    ->label('Teléfono de Contacto')
                    ->tel()
                    ->required()
                    ->maxLength(20),
                \Filament\Forms\Components\Select::make('account_type')
                    ->label('Tipo de Cuenta')
                    ->options([
                        'personal' => 'Personal',
                        'company' => 'Empresa / Negocio',
                    ])
                    ->default('personal')
                    ->live()
                    ->required(),
                \Filament\Forms\Components\TextInput::make('company_name')
                    ->label('Nombre de la Empresa')
                    ->visible(fn (\Filament\Forms\Get $get) => $get('account_type') === 'company')
                    ->required(fn (\Filament\Forms\Get $get) => $get('account_type') === 'company')
                    ->maxLength(255),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getRedirectUrl(): string
    {
        return auth()->user()->is_admin ? '/admin' : '/app';
    }
}