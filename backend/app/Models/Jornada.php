<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jornada extends Model
{
    protected $table = 'jornada';
    protected $primaryKey = 'idjornada';
    public $timestamps = false;

    protected $fillable = [
        'numero_jornada',
        'fecha_inicio',
        'fecha_fin',
        'TEMPORADA_idtemporada',
    ];

    protected $casts = [
        'numero_jornada' => 'integer',
        'TEMPORADA_idtemporada' => 'integer',
    ];

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class, 'JORNADA_idjornada', 'idjornada');
    }
}
