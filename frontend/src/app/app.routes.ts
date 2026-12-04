import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { superadminGuard } from './core/guards/superadmin.guard';

import { InicioComponent } from './publico/pages/inicio/inicio.component';
import { EquiposPublicoComponent } from './publico/pages/equipos/equipos.component';
import { CalendarioPublicoComponent } from './publico/pages/calendario/calendario.component';
import { PosicionesPublicoComponent } from './publico/pages/posiciones/posiciones.component';
import { EstadisticasPublicoComponent } from './publico/pages/estadisticas/estadisticas.component';
import { PlayoffsPublicoComponent } from './publico/pages/playoffs/playoffs.component';

import { LoginComponent } from './admin/pages/login/login.component';
import { DashboardComponent } from './admin/pages/dashboard/dashboard.component';
import { TemporadasAdminComponent } from './admin/pages/temporadas/temporadas.component';
import { EquiposAdminComponent } from './admin/pages/equipos/equipos.component';
import { JugadoresAdminComponent } from './admin/pages/jugadores/jugadores.component';
import { EntrenadoresAdminComponent } from './admin/pages/entrenadores/entrenadores.component';
import { CanchasArbitrosAdminComponent } from './admin/pages/canchas-arbitros/canchas-arbitros.component';
import { PartidosAdminComponent } from './admin/pages/partidos/partidos.component';
import { ResultadosEstadisticasAdminComponent } from './admin/pages/resultados-estadisticas/resultados-estadisticas.component';
import { PosicionesAdminComponent } from './admin/pages/posiciones-admin/posiciones-admin.component';
import { PlayoffsAdminComponent } from './admin/pages/playoffs-admin/playoffs-admin.component';
import { UsuariosAdminComponent } from './admin/pages/usuarios/usuarios.component';
import { ReportesAdminComponent } from './admin/pages/reportes/reportes.component';

export const routes: Routes = [
  { path: '', redirectTo: 'inicio', pathMatch: 'full' },

  // Portal Público
  { path: 'inicio', component: InicioComponent },
  { path: 'equipos', component: EquiposPublicoComponent },
  { path: 'calendario', component: CalendarioPublicoComponent },
  { path: 'posiciones', component: PosicionesPublicoComponent },
  { path: 'estadisticas', component: EstadisticasPublicoComponent },
  { path: 'playoffs', component: PlayoffsPublicoComponent },

  // Panel Administrativo
  { path: 'admin/login', component: LoginComponent },
  { path: 'admin', redirectTo: 'admin/dashboard', pathMatch: 'full' },
  { path: 'admin/dashboard', component: DashboardComponent, canActivate: [authGuard] },
  { path: 'admin/temporadas', component: TemporadasAdminComponent, canActivate: [authGuard] },
  { path: 'admin/equipos', component: EquiposAdminComponent, canActivate: [authGuard] },
  { path: 'admin/jugadores', component: JugadoresAdminComponent, canActivate: [authGuard] },
  { path: 'admin/entrenadores', component: EntrenadoresAdminComponent, canActivate: [authGuard] },
  { path: 'admin/canchas-arbitros', component: CanchasArbitrosAdminComponent, canActivate: [authGuard] },
  { path: 'admin/partidos', component: PartidosAdminComponent, canActivate: [authGuard] },
  { path: 'admin/resultados-estadisticas', component: ResultadosEstadisticasAdminComponent, canActivate: [authGuard] },
  { path: 'admin/posiciones', component: PosicionesAdminComponent, canActivate: [authGuard] },
  { path: 'admin/playoffs', component: PlayoffsAdminComponent, canActivate: [authGuard] },
  { path: 'admin/reportes', component: ReportesAdminComponent, canActivate: [authGuard] },
  { path: 'admin/usuarios', component: UsuariosAdminComponent, canActivate: [authGuard, superadminGuard] },

  { path: '**', redirectTo: 'inicio' },
];
