import { Component, OnDestroy, effect, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import Chart from 'chart.js/auto';
import { SidebarComponent } from '../../../shared/components/sidebar/sidebar.component';
import { ApiService } from '../../../core/services/api.service';
import { TemporadaEstadoService } from '../../../core/services/temporada-estado.service';
import { ApiResponse } from '../../../core/models/liga.models';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink, SidebarComponent],
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.css',
})
export class DashboardComponent implements OnDestroy {
  private api = inject(ApiService);
  private temporadaEstado = inject(TemporadaEstadoService);

  resumen = signal<any>(null);
  private chartBarras?: Chart;
  private chartDona?: Chart;

  constructor() {
    effect(() => {
      const id = this.temporadaEstado.temporadaSeleccionadaId();
      this.cargarResumen(id ?? undefined);
    });
  }

  ngOnDestroy(): void {
    this.chartBarras?.destroy();
    this.chartDona?.destroy();
  }

  cargarResumen(temporadaId?: number): void {
    this.api.get<ApiResponse<any>>('/dashboard/resumen', { temporada_id: temporadaId }).subscribe({
      next: (res) => {
        this.resumen.set(res.data);
        if (res.data) {
          this.renderizarGraficas(res.data);
        }
      },
    });
  }

  private renderizarGraficas(data: any): void {
    setTimeout(() => {
      const c1 = document.getElementById('chartPuntosEquipos') as HTMLCanvasElement | null;
      if (c1) {
        this.chartBarras?.destroy();
        this.chartBarras = new Chart(c1, {
          type: 'bar',
          data: {
            labels: data.chart_puntos_equipos?.labels ?? [],
            datasets: [
              {
                label: 'Puntos a Favor',
                data: data.chart_puntos_equipos?.puntos_favor ?? [],
                backgroundColor: '#ea580c',
                borderRadius: 5,
              },
              {
                label: 'Puntos en Contra',
                data: data.chart_puntos_equipos?.puntos_contra ?? [],
                backgroundColor: '#0f172a',
                borderRadius: 5,
              },
            ],
          },
          options: { responsive: true, maintainAspectRatio: false },
        });
      }

      const c2 = document.getElementById('chartEstadoPartidos') as HTMLCanvasElement | null;
      if (c2) {
        this.chartDona?.destroy();
        const est = data.chart_estado_partidos ?? {};
        this.chartDona = new Chart(c2, {
          type: 'doughnut',
          data: {
            labels: ['Finalizados', 'Programados', 'Cancelados'],
            datasets: [
              {
                data: [est.finalizados ?? 0, est.programados ?? 0, est.cancelados ?? 0],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
              },
            ],
          },
          options: { responsive: true, maintainAspectRatio: false },
        });
      }
    }, 60);
  }
}
