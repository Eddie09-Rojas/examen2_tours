<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ItemReserva;
use App\Models\Reserva;
use App\Models\Salida;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;
    private Salida $salida1;
    private Salida $salida2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cliente = Cliente::create(['nombre' => 'Ana', 'correo' => 'ana@correo.com']);

        $canopy = Tour::create(['nombre' => 'Canopy', 'precio_por_persona' => 50, 'duracion_horas' => 3]);
        $volcan = Tour::create(['nombre' => 'Volcán', 'precio_por_persona' => 30, 'duracion_horas' => 5]);

        $this->salida1 = Salida::create(['tour_id' => $canopy->id, 'fecha' => '2026-12-10', 'cupos_disponibles' => 10]);
        $this->salida2 = Salida::create(['tour_id' => $volcan->id, 'fecha' => '2026-12-11', 'cupos_disponibles' => 5]);
    }

    public function test_reserva_valida_con_dos_salidas_se_registra_y_descuenta_cupos(): void
    {
        $respuesta = $this->postJson('/reservas', [
            'cliente_id' => $this->cliente->id,
            'items' => [
                ['salida_id' => $this->salida1->id, 'cantidad_personas' => 3],
                ['salida_id' => $this->salida2->id, 'cantidad_personas' => 2],
            ],
        ]);

        $respuesta->assertCreated();

        // 3 * 50 + 2 * 30 = 210
        $this->assertDatabaseCount('reservas', 1);
        $this->assertDatabaseHas('reservas', ['cliente_id' => $this->cliente->id, 'total' => 210]);
        $this->assertDatabaseCount('item_reservas', 2);
        $this->assertDatabaseHas('item_reservas', ['salida_id' => $this->salida1->id, 'cantidad_personas' => 3, 'precio_unitario' => 50]);
        $this->assertDatabaseHas('item_reservas', ['salida_id' => $this->salida2->id, 'cantidad_personas' => 2, 'precio_unitario' => 30]);

        $this->assertSame(7, $this->salida1->fresh()->cupos_disponibles);
        $this->assertSame(3, $this->salida2->fresh()->cupos_disponibles);
    }

    public function test_si_la_segunda_salida_no_tiene_cupos_no_se_registra_nada(): void
    {
        $respuesta = $this->postJson('/reservas', [
            'cliente_id' => $this->cliente->id,
            'items' => [
                ['salida_id' => $this->salida1->id, 'cantidad_personas' => 3],
                ['salida_id' => $this->salida2->id, 'cantidad_personas' => 6],
            ],
        ]);

        $respuesta->assertUnprocessable();

        $this->assertSame(0, Reserva::count());
        $this->assertSame(0, ItemReserva::count());
        $this->assertSame(10, $this->salida1->fresh()->cupos_disponibles);
        $this->assertSame(5, $this->salida2->fresh()->cupos_disponibles);
    }
}
