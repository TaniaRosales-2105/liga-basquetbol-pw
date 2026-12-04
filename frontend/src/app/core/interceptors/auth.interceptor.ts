import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';
import { AlertService } from '../services/alert.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const alerts = inject(AlertService);
  const token = auth.obtenerToken();

  const headers: Record<string, string> = {
    Accept: 'application/json',
  };

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  if (req.method === 'GET') {
    headers['Cache-Control'] = 'no-cache, no-store, must-revalidate';
    headers['Pragma'] = 'no-cache';
  }

  const authReq = req.clone({ setHeaders: headers });

  return next(authReq).pipe(
    catchError((err: HttpErrorResponse) => {
      if (err.status === 401 && !req.url.includes('/auth/login')) {
        auth.limpiarSesion();
        alerts.advertencia('Sesión expirada', 'Por favor inicia sesión nuevamente.');
      } else if (err.status === 403) {
        alerts.error('Acceso denegado', err.error?.message || 'No cuentas con permisos para esta acción.');
      } else if (err.status >= 500) {
        alerts.error('Error del servidor', 'Ocurrió un problema en el servidor. Intenta más tarde.');
      }
      return throwError(() => err);
    })
  );
};
