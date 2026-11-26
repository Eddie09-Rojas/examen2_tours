<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guia extends Model
{
    protected $table = 'guias';

    protected $fillable = ['nombre', 'telefono'];

    // Sin relación hacia Salida: la navegabilidad es solo Salida -> Guia.
}
