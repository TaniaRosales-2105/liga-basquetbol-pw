import { Component, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Partido } from '../../../core/models/liga.models';

@Component({
  selector: 'app-inicio',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './inicio.component.html',
  styleUrl: './inicio.component.css',
})
export class InicioComponent {
  api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  resumen = signal<any>(null);
  cargando = signal(false);

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarResumen(id);
      }
    });
  }

  cargarResumen(temporadaId: number): void {
    this.cargando.set(true);
    this.api.get<ApiResponse<any>>('/publico/inicio', { temporada_id: temporadaId }).subscribe({
      next: (res) => {
        this.resumen.set(res.data);
        this.cargando.set(false);
      },
      error: () => this.cargando.set(false),
    });
  }

  proximos(): Partido[] {
    return this.resumen()?.proximos_partidos ?? [];
  }

  ultimos(): Partido[] {
    return this.resumen()?.ultimos_resultados ?? [];
  }
}
