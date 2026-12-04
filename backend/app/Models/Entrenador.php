<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entrenador extends Model
{
    protected $table = 'entrenador';
    protected $primaryKey = 'identrenador';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellidos',
        'telefono',
        'correo',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(EntrenadorHasEquipo::class, 'ENTRENADOR_identrenador', 'identrenador');
    }
}
