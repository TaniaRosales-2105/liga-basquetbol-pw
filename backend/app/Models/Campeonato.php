<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campeonato extends Model
{
    protected $table = 'campeonato';
    protected $primaryKey = 'idcampeonato';
    public $timestamps = false;

    protected $fillable = [
        'fecha_obtencion',
        'TEMPORADA_idtemporada',
        'EQUIPO_idequipo',
    ];

    protected $casts = [
        'TEMPORADA_idtemporada' => 'integer',
        'EQUIPO_idequipo' => 'integer',
    ];

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUIPO_idequipo', 'idequipo');
    }
}
