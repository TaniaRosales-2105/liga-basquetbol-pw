<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipoHasTemporada extends Model
{
    protected $table = 'equipo_has_temporada';
    protected $primaryKey = 'idinscripcion';
    public $timestamps = false;

    protected $fillable = [
        'EQUIPO_idequipo',
        'TEMPORADA_idtemporada',
        'fecha_inscripcion',
        'estado',
    ];

    protected $casts = [
        'EQUIPO_idequipo' => 'integer',
        'TEMPORADA_idtemporada' => 'integer',
    ];

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo', 'idequipo');
    }

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }
}
