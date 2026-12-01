<?php

namespace App\Policies;

use App\Models\User;

/**
 * Solo el Administrador gestiona usuarios (ERS).
 * Filament la usa automáticamente para el recurso de Usuarios.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function view(User $user, User $model): bool
    {
        return $user->esAdministrador();
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, User $model): bool
    {
        return $user->esAdministrador();
    }

    // Nadie puede borrar su propia cuenta (evita quedarse sin administrador).
    public function delete(User $user, User $model): bool
    {
        return $user->esAdministrador() && $user->isNot($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function restore(User $user, User $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}
