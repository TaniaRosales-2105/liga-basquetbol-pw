<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cancha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CanchaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Cancha::orderBy('nombre');
        if ($request->boolean('solo_activos')) {
            $query->activos();
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:cancha,nombre'],
            'direccion' => ['required', 'string', 'max:200'],
            'localidad' => ['nullable', 'string', 'max:100'],
            'capacidad' => ['nullable', 'integer', 'min:0'],
        ]);

        $cancha = Cancha::create([
            ...$datos,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Cancha registrada correctamente.',
            'data' => $cancha,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $cancha = Cancha::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('cancha', 'nombre')->ignore($id, 'idcancha')],
            'direccion' => ['required', 'string', 'max:200'],
            'localidad' => ['nullable', 'string', 'max:100'],
            'capacidad' => ['nullable', 'integer', 'min:0'],
        ]);

        $cancha->update($datos);

        return response()->json([
            'success' => true,
            'message' => 'Cancha actualizada correctamente.',
            'data' => $cancha,
        ]);
    }

    public function toggleEstado(int $id): JsonResponse
    {
        $cancha = Cancha::findOrFail($id);
        $cancha->activo = !$cancha->activo;
        $cancha->save();

        return response()->json([
            'success' => true,
            'message' => $cancha->activo ? 'Cancha activada.' : 'Cancha dada de baja lógica.',
            'data' => $cancha,
        ]);
    }
}
