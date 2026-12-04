import { Component, Input } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AbstractControl } from '@angular/forms';

@Component({
  selector: 'app-campo-error',
  standalone: true,
  imports: [CommonModule],
  template: `
    @if (control && control.invalid && (control.touched || control.dirty)) {
      <div class="text-danger small mt-1">
        @if (control.errors?.['required']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>Este campo es obligatorio.</div>
        }
        @if (control.errors?.['intentoNumero'] || control.errors?.['contieneNumeros']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>No se pueden escribir números; únicamente se permiten letras.</div>
        }
        @if (control.errors?.['soloLetras']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>Únicamente se permiten letras y espacios (sin números ni símbolos).</div>
        }
        @if (control.errors?.['intentoNoNumerico'] || control.errors?.['soloNumeros']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>En este campo únicamente se permiten números.</div>
        }
        @if (control.errors?.['telefonoLongitud']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>El teléfono debe tener entre 7 y 15 dígitos numéricos.</div>
        }
        @if (control.errors?.['correoInvalido'] || control.errors?.['email']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>Ingresa un correo válido que incluya &#64; y dominio (ej. usuario&#64;correo.com).</div>
        }
        @if (control.errors?.['minlength']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>Debe tener al menos {{ control.errors?.['minlength'].requiredLength }} caracteres.</div>
        }
        @if (control.errors?.['maxlength']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>No debe superar {{ control.errors?.['maxlength'].requiredLength }} caracteres.</div>
        }
        @if (control.errors?.['min']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>El valor mínimo permitido es {{ control.errors?.['min'].min }}.</div>
        }
        @if (control.errors?.['max']) {
          <div><i class="bi bi-exclamation-circle me-1"></i>El valor máximo permitido es {{ control.errors?.['max'].max }}.</div>
        }
      </div>
    }
  `,
})
export class CampoErrorComponent {
  @Input() control: AbstractControl | null = null;
}
