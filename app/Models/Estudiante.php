<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $table = 'estudiante';

    protected $primaryKey = 'id_estudiante';

    public $timestamps = false;

    protected $guarded = [];
}