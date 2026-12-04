<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jugador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JugadorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Jugador::orderBy('apellidos')->orderBy('nombre');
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
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\s]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'altura_cm' => ['nullable', 'integer', 'min:100', 'max:250'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
        ]);

        $jugador = Jugador::create([
            ...$datos,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jugador registrado correctamente.',
            'data' => $jugador,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $jugador = Jugador::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\s]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'altura_cm' => ['nullable', 'integer', 'min:100', 'max:250'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
        ]);

        $jugador->update($datos);

        return response()->json([
            'success' => true,
            'message' => 'Jugador actualizado correctamente.',
            'data' => $jugador,
        ]);
    }

    public function toggleEstado(int $id): JsonResponse
    {
        $jugador = Jugador::findOrFail($id);
        $jugador->activo = !$jugador->activo;
        $jugador->save();

        return response()->json([
            'success' => true,
            'message' => $jugador->activo ? 'Jugador activado.' : 'Jugador dado de baja lógica.',
            'data' => $jugador,
        ]);
    }
}
