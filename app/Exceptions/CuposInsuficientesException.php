<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CuposInsuficientesException extends DomainException
{
    public function __construct(public readonly int $salidaId)
    {
        parent::__construct("La salida {$salidaId} no tiene cupos suficientes.");
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => ['items' => [$this->getMessage()]],
        ], 422);
    }
}