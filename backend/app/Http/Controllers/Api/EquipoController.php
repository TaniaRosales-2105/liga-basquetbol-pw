<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EquipoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Equipo::orderBy('nombre');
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
            'nombre' => ['required', 'string', 'max:100', 'unique:equipo,nombre'],
            'nombre_corto' => ['nullable', 'string', 'max:30'],
            'localidad' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $rutaLogo = null;
        if ($request->hasFile('logo')) {
            $rutaLogo = '/storage/' . $request->file('logo')->store('logos', 'public');
        }

        $equipo = Equipo::create([
            'nombre' => $datos['nombre'],
            'nombre_corto' => $datos['nombre_corto'] ?? null,
            'localidad' => $datos['localidad'] ?? null,
            'logo' => $rutaLogo,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Equipo registrado correctamente.',
            'data' => $equipo,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $equipo = Equipo::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('equipo', 'nombre')->ignore($id, 'idequipo')],
            'nombre_corto' => ['nullable', 'string', 'max:30'],
            'localidad' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($equipo->logo && str_starts_with($equipo->logo, '/storage/')) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $equipo->logo));
            }
            $equipo->logo = '/storage/' . $request->file('logo')->store('logos', 'public');
        }

        $equipo->nombre = $datos['nombre'];
        $equipo->nombre_corto = $datos['nombre_corto'] ?? null;
        $equipo->localidad = $datos['localidad'] ?? null;
        $equipo->save();

        return response()->json([
            'success' => true,
            'message' => 'Equipo actualizado correctamente.',
            'data' => $equipo,
        ]);
    }

    public function toggleEstado(int $id): JsonResponse
    {
        $equipo = Equipo::findOrFail($id);
        $equipo->activo = !$equipo->activo;
        $equipo->save();

        return response()->json([
            'success' => true,
            'message' => $equipo->activo ? 'Equipo activado.' : 'Equipo dado de baja lógica.',
            'data' => $equipo,
        ]);
    }
}
