<?php

namespace App\Services;

use App\Models\Reserva;
use App\Models\Salida;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioReservas
{
    /**
     * Registra una reserva con sus ítems, descuenta los cupos de cada salida
     * y calcula el total. Si alguna salida no tiene cupos suficientes no se
     * registra nada (la transacción se revierte).
     *
     * @param  array<int, array{salida_id: int, cantidad_personas: int}>  $items
     */
    public function reservar(int $clienteId, array $items): Reserva
    {
        return DB::transaction(function () use ($clienteId, $items) {
            $reserva = Reserva::create([
                'cliente_id' => $clienteId,
                'fecha' => now()->toDateString(),
                'total' => 0,
            ]);

            $total = 0;

            foreach ($items as $indice => $item) {
                $cantidad = (int) $item['cantidad_personas'];

                // Bloquea la fila de la salida hasta terminar la transacción
                // (concurrencia: dos clientes reservando los últimos cupos).
                $salida = Salida::with('tour')
                    ->lockForUpdate()
                    ->findOrFail($item['salida_id']);

                // Descuento atómico y condicionado: solo se aplica si todavía
                // hay cupos suficientes en el momento de escribir.
                $actualizadas = Salida::whereKey($salida->id)
                    ->where('cupos_disponibles', '>=', $cantidad)
                    ->decrement('cupos_disponibles', $cantidad);

                if ($actualizadas === 0) {
                    throw ValidationException::withMessages([
                        "items.$indice.cantidad_personas" => "La salida {$salida->id} no tiene cupos suficientes.",
                    ]);
                }

                // Se guarda el precio por persona vigente del tour.
                $precioUnitario = $salida->tour->precio_por_persona;

                $reserva->salidas()->attach($salida->id, [
                    'cantidad_personas' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                ]);

                $total += $cantidad * $precioUnitario;
            }

            $reserva->update(['total' => $total]);

            return $reserva->load('salidas');
        });
    }
}
