import { Component, computed, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse, Equipo } from '../../../core/models/liga.models';

@Component({
  selector: 'app-equipos-publico',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './equipos.component.html',
  styleUrl: './equipos.component.css',
})
export class EquiposPublicoComponent {
  api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  equipos = signal<Equipo[]>([]);
  busqueda = signal('');
  equipoSeleccionado = signal<Equipo | null>(null);
  entrenador = signal('Por asignar');
  jugadores = signal<any[]>([]);

  equiposFiltrados = computed(() => {
    const q = this.busqueda().trim().toLowerCase();
    if (!q) return this.equipos();
    return this.equipos().filter(
      (e) =>
        e.nombre.toLowerCase().includes(q) ||
        (e.localidad ?? '').toLowerCase().includes(q) ||
        (e.nombre_corto ?? '').toLowerCase().includes(q)
    );
  });

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarEquipos(id);
      }
    });
  }

  cargarEquipos(temporadaId: number): void {
    this.api.get<ApiResponse<Equipo[]>>('/publico/equipos', { temporada_id: temporadaId }).subscribe({
      next: (res) => this.equipos.set(res.data ?? []),
    });
  }

  verPlantilla(equipo: Equipo): void {
    const tempId = this.temporadaEstado.temporadaSeleccionadaId();
    this.equipoSeleccionado.set(equipo);
    this.jugadores.set([]);
    this.entrenador.set('Cargando...');

    this.api.get<any>(`/publico/equipos/${equipo.idequipo}/plantilla`, { temporada_id: tempId }).subscribe({
      next: (res) => {
        this.entrenador.set(res.entrenador || 'Por asignar');
        this.jugadores.set(res.jugadores ?? []);
      },
    });
  }
}
