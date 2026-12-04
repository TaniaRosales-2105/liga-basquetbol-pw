<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(): JsonResponse
    {
        $usuarios = Usuario::orderBy('idusuario')->get();

        return response()->json([
            'success' => true,
            'data' => $usuarios,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'usuario' => ['required', 'string', 'max:50', 'unique:usuario,usuario'],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
            'rol' => ['required', Rule::in(['admin', 'superadmin'])],
            'contrasena' => ['required', 'string', 'min:8'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
        ]);

        $nuevo = Usuario::create([
            'nombre' => $datos['nombre'],
            'usuario' => $datos['usuario'],
            'correo' => $datos['correo'] ?? null,
            'rol' => $datos['rol'],
            'contrasena_hash' => Hash::make($datos['contrasena']),
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario administrador creado.',
            'data' => $nuevo,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $usuario = Usuario::findOrFail($id);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'usuario' => ['required', 'string', 'max:50', Rule::unique('usuario', 'usuario')->ignore($id, 'idusuario')],
            'correo' => ['nullable', 'email:rfc', 'max:100'],
            'rol' => ['required', Rule::in(['admin', 'superadmin'])],
            'contrasena' => ['nullable', 'string', 'min:8'],
        ], [
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
        ]);

        if ($usuario->esSuperadmin() && $datos['rol'] !== 'superadmin') {
            $otrosSuper = Usuario::where('rol', 'superadmin')->where('activo', true)->where('idusuario', '!=', $id)->count();
            if ($otrosSuper === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe existir al menos un superadmin activo en el sistema.',
                ], 422);
            }
        }

        $usuario->nombre = $datos['nombre'];
        $usuario->usuario = $datos['usuario'];
        $usuario->correo = $datos['correo'] ?? null;
        $usuario->rol = $datos['rol'];
        if (!empty($datos['contrasena'])) {
            $usuario->contrasena_hash = Hash::make($datos['contrasena']);
        }
        $usuario->save();

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado.',
            'data' => $usuario,
        ]);
    }

    public function toggleEstado(Request $request, int $id): JsonResponse
    {
        $usuario = Usuario::findOrFail($id);

        if ($request->user()->idusuario === $usuario->idusuario) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes desactivar tu propia cuenta.',
            ], 422);
        }

        if ($usuario->activo && $usuario->esSuperadmin()) {
            $otrosSuper = Usuario::where('rol', 'superadmin')->where('activo', true)->where('idusuario', '!=', $id)->count();
            if ($otrosSuper === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes desactivar al último superadmin activo.',
                ], 422);
            }
        }

        $usuario->activo = !$usuario->activo;
        $usuario->save();

        if (!$usuario->activo) {
            $usuario->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => $usuario->activo ? 'Usuario activado.' : 'Usuario desactivado.',
            'data' => $usuario,
        ]);
    }
}
