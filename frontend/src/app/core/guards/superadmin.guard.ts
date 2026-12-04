import { CanActivateFn, Router } from '@angular/router';
import { inject } from '@angular/core';
import { AuthService } from '../services/auth.service';

export const superadminGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);
  if (auth.estaAutenticado() && auth.esSuperadmin()) {
    return true;
  }
  return router.createUrlTree(['/admin/dashboard']);
};
