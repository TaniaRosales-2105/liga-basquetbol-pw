<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jugador extends Model
{
    protected $table = 'jugador';
    protected $primaryKey = 'idjugador';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellidos',
        'fecha_nacimiento',
        'altura_cm',
        'activo',
    ];

    protected $casts = [
        'altura_cm' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function equiposHistorial(): HasMany
    {
        return $this->hasMany(JugadorHasEquipo::class, 'JUGADOR_idjugador', 'idjugador');
    }

    public function estadisticas(): HasMany
    {
        return $this->hasMany(JugadorHasPartido::class, 'JUGADOR_idjugador', 'idjugador');
    }
}
