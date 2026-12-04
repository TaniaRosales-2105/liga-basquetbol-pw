<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntrenadorHasEquipo extends Model
{
    protected $table = 'entrenador_has_equipo';
    protected $primaryKey = 'identrenador_equipo';
    public $timestamps = false;

    protected $fillable = [
        'ENTRENADOR_identrenador',
        'EQUIPO_idequipo',
        'TEMPORADA_idtemporada',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'ENTRENADOR_identrenador' => 'integer',
        'EQUIPO_idequipo' => 'integer',
        'TEMPORADA_idtemporada' => 'integer',
    ];

    public function entrenador(): BelongsTo
    {
        return $this->belongsTo(Entrenador::class, 'ENTRENADOR_identrenador', 'identrenador');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo', 'idequipo');
    }

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }
}
