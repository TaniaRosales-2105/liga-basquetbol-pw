<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Arbitro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArbitroController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Arbitro::orderBy('apellidos')->orderBy('nombre');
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
            'telefono' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
            'telefono.regex' => 'El teléfono solo debe contener entre 7 y 15 dígitos numéricos.',
        ]);

        $arbitro = Arbitro::create([
            ...$datos,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Árbitro registrado correctamente.',
            'data' => $arbitro,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $arbitro = Arbitro::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'regex:/^[\pL\s]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'telefono' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo deben contener letras y espacios.',
            'telefono.regex' => 'El teléfono solo debe contener entre 7 y 15 dígitos numéricos.',
        ]);

        $arbitro->update($datos);

        return response()->json([
            'success' => true,
            'message' => 'Árbitro actualizado correctamente.',
            'data' => $arbitro,
        ]);
    }

    public function toggleEstado(int $id): JsonResponse
    {
        $arbitro = Arbitro::findOrFail($id);
        $arbitro->activo = !$arbitro->activo;
        $arbitro->save();

        return response()->json([
            'success' => true,
            'message' => $arbitro->activo ? 'Árbitro activado.' : 'Árbitro dado de baja lógica.',
            'data' => $arbitro,
        ]);
    }
}
