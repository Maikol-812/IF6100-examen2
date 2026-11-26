<?php

namespace App\Services;

use App\Exceptions\CuposInsuficientesException;
use App\Models\ItemReserva;
use App\Models\Reserva;
use App\Models\Salida;
use Illuminate\Support\Facades\DB;


class ServicioReservas
{
   
    public function reservar(int $clienteId, array $items): Reserva
    {
        return DB::transaction(function () use ($clienteId, $items) {
            $reserva = Reserva::create([
                'cliente_id' => $clienteId,
                'fecha' => now()->toDateString(),
                'total' => 0,
            ]);

            $items = collect($items)->sortBy('salida_id');

            $total = 0;

            foreach ($items as $item) {
                $personas = (int) $item['cantidad_personas'];
                $salida = Salida::with('tour')->findOrFail($item['salida_id']);

               $filasAfectadas = Salida::whereKey($salida->id)
                    ->where('cupos_disponibles', '>=', $personas)
                    ->decrement('cupos_disponibles', $personas);

                if ($filasAfectadas === 0) {
                    throw new CuposInsuficientesException($salida->id);
                }

                 $precioUnitario = $salida->tour->precio_por_persona;

                ItemReserva::create([
                    'reserva_id' => $reserva->id,
                    'salida_id' => $salida->id,
                    'cantidad_personas' => $personas,
                    'precio_unitario' => $precioUnitario,
                ]);

                $total += $personas * (float) $precioUnitario;
            }

            $reserva->update(['total' => round($total, 2)]);

            return $reserva->load('salidas');
        });
    }
}