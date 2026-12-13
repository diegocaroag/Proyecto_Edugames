<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $fillable = [
        'id_persona',
        'id_rol',
        'nombre_usuario',
        'contrasena',
        'estado',
    ];

    protected $hidden = [
        'contrasena',
    ];

    protected function casts(): array
    {
        return [
            'contrasena' => 'hashed',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->contrasena;
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    public function initials(): string
    {
        return Str::of($this->nombre_usuario ?? '')
            ->explode(' ')
            ->map(fn (string $part) => Str::of($part)->substr(0, 1))
            ->implode('');
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function esAdmin(): bool
    {
        return (int) $this->id_rol === 4;
    }

    public function esDocente(): bool
    {
        return (int) $this->id_rol === 2;
    }

    public function esEstudiante(): bool
    {
        return (int) $this->id_rol === 1;
    }

    public function esAcudiente(): bool
    {
        return (int) $this->id_rol === 3;
    }
}