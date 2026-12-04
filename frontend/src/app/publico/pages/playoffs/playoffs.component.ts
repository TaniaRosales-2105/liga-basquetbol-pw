import { Component, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';

@Component({
  selector: 'app-playoffs-publico',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './playoffs.component.html',
  styleUrl: './playoffs.component.css',
})
export class PlayoffsPublicoComponent {
  api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  fases = signal<any[]>([]);
  campeon = signal<any>(null);

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarPlayoffs(id);
      }
    });
  }

  cargarPlayoffs(temporadaId: number): void {
    this.api.get<any>('/publico/playoffs', { temporada_id: temporadaId }).subscribe({
      next: (res) => {
        this.fases.set(res.fases ?? []);
        this.campeon.set(res.campeon ?? null);
      },
    });
  }

  crucesDeFase(orden: number): any[] {
    return this.fases().find((f) => f.orden === orden)?.enfrentamientos ?? [];
  }
}
