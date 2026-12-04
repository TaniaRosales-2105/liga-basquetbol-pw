<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnfrentamientoPlayoff extends Model
{
    protected $table = 'enfrentamiento_playoff';
    protected $primaryKey = 'idenfrentamiento_playoff';
    public $timestamps = false;

    protected $fillable = [
        'numero_cruce',
        'FASE_PLAYOFF_idfase_playoff',
        'EQUIPO_idequipo_superior',
        'EQUIPO_idequipo_inferior',
        'EQUIPO_idequipo_ganador',
        'PARTIDO_idpartido',
    ];

    protected $casts = [
        'numero_cruce' => 'integer',
        'FASE_PLAYOFF_idfase_playoff' => 'integer',
        'EQUIPO_idequipo_superior' => 'integer',
        'EQUIPO_idequipo_inferior' => 'integer',
        'EQUIPO_idequipo_ganador' => 'integer',
        'PARTIDO_idpartido' => 'integer',
    ];

    public function fase(): BelongsTo
    {
        return $this->belongsTo(FasePlayoff::class, 'FASE_PLAYOFF_idfase_playoff', 'idfase_playoff');
    }

    public function equipoSuperior(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo_superior', 'idequipo');
    }

    public function equipoInferior(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo_inferior', 'idequipo');
    }

    public function equipoGanador(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo_ganador', 'idequipo');
    }

    public function partido(): BelongsTo
    {
        return $this->belongsTo(Partido::class, 'PARTIDO_idpartido', 'idpartido');
    }
}
