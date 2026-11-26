<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salida extends Model
{
    protected $fillable = ['tour_id', 'guia_id', 'fecha', 'cupos_disponibles'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cupos_disponibles' => 'integer',
        ];
    }

    // Parte de la composición con Tour (1)
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    // Salida 0..* -> 0..1 Guia (navegable solo hacia Guia)
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class);
    }

    // Sin relación hacia Reserva: la navegabilidad es solo Reserva -> Salida.
}
