<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Salida;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private function salida(string $nombreTour, float $precio, int $cupos): Salida
    {
        $tour = Tour::create([
            'nombre' => $nombreTour,
            'precio_por_persona' => $precio,
            'duracion_horas' => 4,
        ]);

        return Salida::create([
            'tour_id' => $tour->id,
            'fecha' => '2026-12-15',
            'cupos_disponibles' => $cupos,
        ]);
    }

    private function cliente(): Cliente
    {
        return Cliente::create([
            'nombre' => 'María Solís',
            'correo' => 'maria@example.com',
        ]);
    }

    public function test_una_reserva_valida_con_dos_salidas_se_registra_y_descuenta_los_cupos(): void
    {
        $cliente = $this->cliente();
        $salida1 = $this->salida('Volcán Rincón de la Vieja', 50, 10);
        $salida2 = $this->salida('Río Celeste', 30, 8);

        $respuesta = $this->postJson('/reservas', [
            'cliente_id' => $cliente->id,
            'items' => [
                ['salida_id' => $salida1->id, 'cantidad_personas' => 3],
                ['salida_id' => $salida2->id, 'cantidad_personas' => 2],
            ],
        ]);

        $respuesta->assertCreated();

        $this->assertDatabaseCount('reservas', 1);
        $this->assertDatabaseHas('reservas', [
            'cliente_id' => $cliente->id,
            'total' => 210,
        ]);

        $this->assertDatabaseCount('item_reservas', 2);
        $this->assertDatabaseHas('item_reservas', [
            'salida_id' => $salida1->id,
            'cantidad_personas' => 3,
            'precio_unitario' => 50,
        ]);
        $this->assertDatabaseHas('item_reservas', [
            'salida_id' => $salida2->id,
            'cantidad_personas' => 2,
            'precio_unitario' => 30,
        ]);

        $this->assertSame(7, $salida1->fresh()->cupos_disponibles);
        $this->assertSame(6, $salida2->fresh()->cupos_disponibles);
    }

    public function test_si_la_segunda_salida_no_tiene_cupos_no_queda_ningun_registro(): void
    {
        $cliente = $this->cliente();
        $salida1 = $this->salida('Volcán Rincón de la Vieja', 50, 10);
        $salida2 = $this->salida('Río Celeste', 30, 1); // solo 1 cupo

        $respuesta = $this->postJson('/reservas', [
            'cliente_id' => $cliente->id,
            'items' => [
                ['salida_id' => $salida1->id, 'cantidad_personas' => 3],
                ['salida_id' => $salida2->id, 'cantidad_personas' => 2], // pide 2, hay 1
            ],
        ]);

        $respuesta->assertStatus(422);

        $this->assertDatabaseCount('reservas', 0);
        $this->assertDatabaseCount('item_reservas', 0);

        $this->assertSame(10, $salida1->fresh()->cupos_disponibles);
        $this->assertSame(1, $salida2->fresh()->cupos_disponibles);
    }
}