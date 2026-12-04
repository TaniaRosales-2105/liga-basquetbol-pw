import { Injectable, inject, signal } from '@angular/core';
import { ApiService } from './api.service';
import { ApiResponse, Temporada } from '../models/liga.models';

@Injectable({ providedIn: 'root' })
export class TemporadaEstadoService {
  private api = inject(ApiService);

  temporadas = signal<Temporada[]>([]);
  temporadaSeleccionadaId = signal<number | null>(null);

  constructor() {
    this.cargarTemporadas();
  }

  cargarTemporadas(): void {
    this.api.get<ApiResponse<Temporada[]>>('/publico/temporadas').subscribe({
      next: (res) => {
        const lista = res.data ?? [];
        this.temporadas.set(lista);
        const actual = this.temporadaSeleccionadaId();
        if (lista.length > 0 && (!actual || !lista.some((t) => t.idtemporada === actual))) {
          this.temporadaSeleccionadaId.set(lista[0].idtemporada);
        }
      },
    });
  }

  seleccionarTemporada(id: number): void {
    this.temporadaSeleccionadaId.set(id);
  }
}
