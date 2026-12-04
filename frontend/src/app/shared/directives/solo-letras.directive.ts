import { Directive, HostListener, Optional } from '@angular/core';
import { NgControl } from '@angular/forms';

@Directive({
  selector: '[appSoloLetras]',
  standalone: true,
})
export class SoloLetrasDirective {
  private readonly teclasControl = new Set([
    'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
    'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End',
  ]);

  constructor(@Optional() private ngControl: NgControl) {}

  @HostListener('keydown', ['$event'])
  onKeyDown(event: KeyboardEvent): void {
    if (event.ctrlKey || event.metaKey || event.altKey || this.teclasControl.has(event.key)) {
      return;
    }

    if (/^[0-9]$/.test(event.key)) {
      event.preventDefault();
      this.marcarError('intentoNumero');
      return;
    }

    if (!/^[a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s]$/.test(event.key)) {
      event.preventDefault();
      this.marcarError('soloLetras');
      return;
    }

    this.limpiarAvisoTemporal();
  }

  @HostListener('input', ['$event'])
  onInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const original = input.value;
    const limpio = original.replace(/[^a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s]/g, '');
    if (original !== limpio) {
      const teniaNumeros = /[0-9]/.test(original);
      input.value = limpio;
      this.ngControl?.control?.setValue(limpio, { emitEvent: false });
      this.marcarError(teniaNumeros ? 'intentoNumero' : 'soloLetras');
    }
  }

  private marcarError(clave: string): void {
    const ctrl = this.ngControl?.control;
    if (!ctrl) return;
    ctrl.markAsTouched();
    ctrl.setErrors({ ...(ctrl.errors ?? {}), [clave]: true });
  }

  private limpiarAvisoTemporal(): void {
    const ctrl = this.ngControl?.control;
    if (!ctrl || !ctrl.errors) return;
    const { intentoNumero, soloLetras, ...resto } = ctrl.errors;
    if (intentoNumero || soloLetras) {
      ctrl.setErrors(Object.keys(resto).length ? resto : null);
      ctrl.updateValueAndValidity({ emitEvent: false });
    }
  }
}
