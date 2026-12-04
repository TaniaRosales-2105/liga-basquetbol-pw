export interface ApiResponse<T = any> {
  success: boolean;
  message?: string;
  data?: T;
}

export interface Usuario {
  idusuario: number;
  nombre: string;
  usuario: string;
  correo?: string | null;
  rol: 'admin' | 'superadmin';
  activo?: boolean;
}

export interface Temporada {
  idtemporada: number;
  nombre: string;
  division: string;
  cupo_equipos: number;
  puntos_victoria: number;
  puntos_derrota: number;
  fecha_inicio: string;
  fecha_fin: string;
  estado: 'planificada' | 'en_curso' | 'finalizada';
  activo: boolean;
  equipos_inscritos_count?: number;
}

export interface Equipo {
  idequipo: number;
  nombre: string;
  nombre_corto?: string | null;
  localidad?: string | null;
  logo?: string | null;
  activo?: boolean;
}

export interface Jugador {
  idjugador: number;
  nombre: string;
  apellidos: string;
  fecha_nacimiento?: string | null;
  altura_cm?: number | null;
  activo?: boolean;
}

export interface Entrenador {
  identrenador: number;
  nombre: string;
  apellidos: string;
  telefono?: string | null;
  correo?: string | null;
  activo?: boolean;
}

export interface Arbitro {
  idarbitro: number;
  nombre: string;
  apellidos: string;
  telefono?: string | null;
  correo?: string | null;
  activo?: boolean;
}

export interface Cancha {
  idcancha: number;
  nombre: string;
  direccion: string;
  localidad?: string | null;
  capacidad?: number | null;
  activo?: boolean;
}

export interface PosicionFiba {
  posicion: number;
  idequipo: number;
  equipo: string;
  nombre_corto?: string | null;
  logo?: string | null;
  pj: number;
  pg: number;
  pp: number;
  pf: number;
  pc: number;
  dif: number;
  puntos: number;
  clasifica_playoffs: boolean;
}

export interface Partido {
  idpartido: number;
  fecha_hora: string;
  tipo: 'regular' | 'playoff';
  estado: 'programado' | 'finalizado' | 'cancelado';
  TEMPORADA_idtemporada: number;
  JORNADA_idjornada?: number | null;
  CANCHA_idcancha: number;
  EQUIPO_idequipo_local: number;
  EQUIPO_idequipo_visitante: number;
  jornada?: { idjornada: number; numero_jornada: number } | null;
  cancha?: Cancha | null;
  equipo_local?: Equipo | null;
  equipo_visitante?: Equipo | null;
  resultado?: {
    idresultado: number;
    puntos_local: number;
    puntos_visitante: number;
    fecha_registro: string;
  } | null;
  arbitros_asignados?: Array<{
    idpartido_arbitro: number;
    ARBITRO_idarbitro: number;
    funcion?: string | null;
    arbitro?: Arbitro;
  }>;
}
