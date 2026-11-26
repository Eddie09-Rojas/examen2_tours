<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reserva extends Model
{
    protected $fillable = ['cliente_id', 'fecha', 'total'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total' => 'decimal:2',
        ];
    }

    // Reserva 0..* — 1 Cliente (bidireccional)
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    // Reserva 0..* -> 1..* Salida, con clase asociación ItemReserva
    public function salidas(): BelongsToMany
    {
        return $this->belongsToMany(Salida::class, 'item_reservas')
            ->using(ItemReserva::class)
            ->withPivot(['id', 'cantidad_personas', 'precio_unitario'])
            ->withTimestamps();
    }
}
