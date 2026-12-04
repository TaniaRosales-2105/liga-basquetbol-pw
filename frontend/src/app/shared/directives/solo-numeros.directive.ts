import { Directive, HostListener, Optional } from '@angular/core';
import { NgControl } from '@angular/forms';

@Directive({
  selector: '[appSoloNumeros]',
  standalone: true,
})
export class SoloNumerosDirective {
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

    if (!/^[0-9]$/.test(event.key)) {
      event.preventDefault();
      const ctrl = this.ngControl?.control;
      if (ctrl) {
        ctrl.markAsTouched();
        ctrl.setErrors({ ...(ctrl.errors ?? {}), intentoNoNumerico: true });
      }
      return;
    }

    const ctrl = this.ngControl?.control;
    if (ctrl?.errors?.['intentoNoNumerico']) {
      const { intentoNoNumerico, ...resto } = ctrl.errors;
      ctrl.setErrors(Object.keys(resto).length ? resto : null);
      ctrl.updateValueAndValidity({ emitEvent: false });
    }
  }

  @HostListener('input', ['$event'])
  onInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const original = input.value;
    const limpio = original.replace(/[^0-9]/g, '');
    if (original !== limpio) {
      input.value = limpio;
      const ctrl = this.ngControl?.control;
      if (ctrl) {
        ctrl.setValue(limpio, { emitEvent: false });
        ctrl.markAsTouched();
        ctrl.setErrors({ ...(ctrl.errors ?? {}), intentoNoNumerico: true });
      }
    }
  }
}
