<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Acudiente extends Model
{
    protected $table = 'acudiente';

    protected $primaryKey = 'id_acudiente';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'id_persona',
        'parentesco',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function estudiantes(): BelongsToMany
    {
        return $this->belongsToMany(
            Estudiante::class,
            'acudiente_estudiante',
            'id_acudiente',
            'id_estudiante'
        );
    }
}