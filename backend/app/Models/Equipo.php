<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipo extends Model
{
    protected $table = 'equipo';
    protected $primaryKey = 'idequipo';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'nombre_corto',
        'localidad',
        'logo',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(EquipoHasTemporada::class, 'EQUIPO_idequipo', 'idequipo');
    }

    public function jugadoresHistorial(): HasMany
    {
        return $this->hasMany(JugadorHasEquipo::class, 'EQUIPO_idequipo', 'idequipo');
    }

    public function entrenadoresHistorial(): HasMany
    {
        return $this->hasMany(EntrenadorHasEquipo::class, 'EQUIPO_idequipo', 'idequipo');
    }
}
