import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { CampoErrorComponent } from '../../../shared/components/campo-error/campo-error.component';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink, CampoErrorComponent],
  templateUrl: './login.component.html',
  styleUrl: './login.component.css',
})
export class LoginComponent {
  private fb = inject(FormBuilder);
  private auth = inject(AuthService);
  private router = inject(Router);

  mostrarPassword = signal(false);
  enviando = signal(false);
  errorLogin = signal('');

  form = this.fb.nonNullable.group({
    usuario: ['', [Validators.required]],
    contrasena: ['', [Validators.required]],
  });

  onSubmit(): void {
    this.errorLogin.set('');
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    this.enviando.set(true);
    const { usuario, contrasena } = this.form.getRawValue();
    this.auth.login(usuario, contrasena).subscribe({
      next: () => {
        this.enviando.set(false);
        this.router.navigate(['/admin/dashboard']);
      },
      error: (err) => {
        this.enviando.set(false);
        this.errorLogin.set(err.error?.message || 'Usuario o contraseña incorrectos.');
      },
    });
  }
}
