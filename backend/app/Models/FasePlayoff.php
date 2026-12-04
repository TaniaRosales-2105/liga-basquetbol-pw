<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FasePlayoff extends Model
{
    protected $table = 'fase_playoff';
    protected $primaryKey = 'idfase_playoff';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'orden',
        'TEMPORADA_idtemporada',
    ];

    protected $casts = [
        'orden' => 'integer',
        'TEMPORADA_idtemporada' => 'integer',
    ];

    public function temporada(): BelongsTo
    {
        return $this->belongsTo(Temporada::class, 'TEMPORADA_idtemporada', 'idtemporada');
    }

    public function enfrentamientos(): HasMany
    {
        return $this->hasMany(EnfrentamientoPlayoff::class, 'FASE_PLAYOFF_idfase_playoff', 'idfase_playoff')
            ->orderBy('numero_cruce');
    }
}
