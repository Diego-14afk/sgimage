<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Schema;

/**
 * Inicio de sesión sin la casilla "Recordarme": el ERS exige que la sesión
 * expire tras 30 minutos de inactividad (SESSION_LIFETIME), y la cookie de
 * "recordarme" volvería a iniciar sesión sin pedir la contraseña.
 */
class Login extends BaseLogin
{
    // Aunque alguien envíe "remember" manipulando la petición, se ignora.
    public function authenticate(): ?LoginResponse
    {
        unset($this->data['remember']);

        return parent::authenticate();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
            ]);
    }
}
