<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'is_super_admin', 'can_crear', 'can_editar', 'can_eliminar', 'can_manage_hr', 'can_manage_equipment'];

    protected $hidden = ['password', 'remember_token'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'can_crear' => 'boolean',
            'can_editar' => 'boolean',
            'can_eliminar' => 'boolean',
            'can_manage_hr' => 'boolean',
            'can_manage_equipment' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function puedeCrear(): bool
    {
        return $this->puedeGestionarEquipos() && ($this->isSuperAdmin() || (bool) $this->can_crear);
    }

    public function puedeEditar(): bool
    {
        return $this->puedeGestionarEquipos() && ($this->isSuperAdmin() || (bool) $this->can_editar);
    }

    public function puedeEliminar(): bool
    {
        return $this->puedeGestionarEquipos() && ($this->isSuperAdmin() || (bool) $this->can_eliminar);
    }

    public function puedeGestionarRRHH(): bool
    {
        return $this->isSuperAdmin() || (bool) $this->can_manage_hr;
    }

    public function puedeGestionarEquipos(): bool
    {
        return $this->isSuperAdmin() || (bool) $this->can_manage_equipment;
    }

    public function puedeElegirPlataforma(): bool
    {
        return $this->puedeGestionarEquipos() && $this->puedeGestionarRRHH();
    }

    public function rutaDeInicio(): string
    {
        if ($this->puedeGestionarEquipos() && ! $this->puedeGestionarRRHH()) {
            return 'dashboard';
        }

        if ($this->puedeGestionarRRHH() && ! $this->puedeGestionarEquipos()) {
            return 'rrhh.index';
        }

        return 'plataformas.index';
    }
}
