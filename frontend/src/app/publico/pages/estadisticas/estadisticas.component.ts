import { ChangeDetectorRef, Component, OnDestroy, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import Chart from 'chart.js/auto';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { actualizarConDataTable, destruirDataTable } from '../../../shared/utils/datatable.helper';

@Component({
  selector: 'app-estadisticas-publico',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './estadisticas.component.html',
  styleUrl: './estadisticas.component.css',
})
export class EstadisticasPublicoComponent implements OnDestroy {
  private cdr = inject(ChangeDetectorRef);
  private api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  lideres = signal<any>(null);
  estadisticas = signal<any[]>([]);
  mostrarTabla = signal(true);
  private chart?: Chart;

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      if (id) {
        this.cargarEstadisticas(id);
      }
    });
  }

  ngOnDestroy(): void {
    destruirDataTable('#tablaEstadisticasPublico');
    this.chart?.destroy();
  }

  cargarEstadisticas(temporadaId: number): void {
    this.api.get<any>('/publico/estadisticas', { temporada_id: temporadaId }).subscribe({
      next: (res) => {
        const filas = res.data ?? [];
        actualizarConDataTable(
          '#tablaEstadisticasPublico',
          this.mostrarTabla,
          () => {
            this.lideres.set(res.lideres ?? null);
            this.estadisticas.set(filas);
          },
          this.cdr
        );
        this.renderizarGrafica(filas.slice(0, 10));
      },
    });
  }

  private renderizarGrafica(top10: any[]): void {
    setTimeout(() => {
      const canvas = document.getElementById('chartTopAnotadores') as HTMLCanvasElement | null;
      if (!canvas) return;
      this.chart?.destroy();
      this.chart = new Chart(canvas, {
        type: 'bar',
        data: {
          labels: top10.map((j) => j.jugador),
          datasets: [
            {
              label: 'Puntos acumulados',
              data: top10.map((j) => j.puntos),
              backgroundColor: '#ea580c',
              borderRadius: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
        },
      });
    }, 50);
  }
}
