<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:50'],
            'contrasena' => ['required', 'string'],
        ]);

        $user = Usuario::where('usuario', $datos['usuario'])->first();

        // Mensaje genérico para no revelar si el usuario existe (RF-01)
        if (!$user || !$user->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        if ($user->bloqueado_hasta && Carbon::now()->lt($user->bloqueado_hasta)) {
            $minutosRestantes = max(1, (int) Carbon::now()->diffInMinutes($user->bloqueado_hasta, false));
            return response()->json([
                'success' => false,
                'message' => "Cuenta bloqueada temporalmente por intentos fallidos. Intenta en {$minutosRestantes} min.",
            ], 429);
        }

        if (!Hash::check($datos['contrasena'], $user->contrasena_hash)) {
            $user->intentos_fallidos = $user->intentos_fallidos + 1;
            if ($user->intentos_fallidos >= self::MAX_INTENTOS) {
                $user->bloqueado_hasta = Carbon::now()->addMinutes(self::MINUTOS_BLOQUEO);
                $user->intentos_fallidos = 0;
            }
            $user->save();

            return response()->json([
                'success' => false,
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $user->intentos_fallidos = 0;
        $user->bloqueado_hasta = null;
        $user->save();

        $token = $user->createToken('liga-admin-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'usuario' => [
                'idusuario' => $user->idusuario,
                'nombre' => $user->nombre,
                'usuario' => $user->usuario,
                'correo' => $user->correo,
                'rol' => $user->rol,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'usuario' => $request->user(),
        ]);
    }

    public function cambiarPassword(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'contrasena_actual' => ['required', 'string'],
            'contrasena_nueva' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (!Hash::check($datos['contrasena_actual'], $user->contrasena_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual no es correcta.',
            ], 422);
        }

        $user->contrasena_hash = Hash::make($datos['contrasena_nueva']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }
}
