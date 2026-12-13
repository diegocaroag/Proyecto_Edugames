<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActividadEvaluativa extends Model
{
    protected $table = 'actividad_evaluativa';

    protected $primaryKey = 'codigo_actividad';

    public $timestamps = false;

    protected $fillable = [
        'nombre_actividad',
        'tipo_actividad',
        'codigo_asignatura',
        'id_docente',
    ];
}