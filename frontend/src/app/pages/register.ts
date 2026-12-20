import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { apiErrorMessage } from '../core/api.service';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-register',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="card narrow">
      <h1>Create an account</h1>
      <form novalidate (submit)="submit($event)">
        <label for="name">Name</label>
        <input #nameInput id="name" name="name" autocomplete="name" required maxlength="100"
               [value]="name()" (input)="name.set(nameInput.value)" />
        <label for="email">Email</label>
        <input #emailInput id="email" name="email" type="email" autocomplete="email" required
               [value]="email()" (input)="email.set(emailInput.value)" />
        <label for="password">Password (at least 8 characters)</label>
        <input #passwordInput id="password" name="password" type="password" autocomplete="new-password" required minlength="8"
               [value]="password()" (input)="password.set(passwordInput.value)" />
        @if (error()) {
          <p class="error" role="alert">{{ error() }}</p>
        }
        <button type="submit" [disabled]="loading()">{{ loading() ? 'Creating…' : 'Create account' }}</button>
      </form>
      <p class="muted">Already registered? <a routerLink="/login">Log in</a></p>
    </section>
  `,
})
export class RegisterPage {
  private auth = inject(AuthService);
  private router = inject(Router);

  readonly name = signal('');
  readonly email = signal('');
  readonly password = signal('');
  readonly loading = signal(false);
  readonly error = signal('');

  submit(event?: Event): void {
    event?.preventDefault();
    if (this.password().length < 8) {
      this.error.set('Password must be at least 8 characters.');
      return;
    }
    this.loading.set(true);
    this.error.set('');
    this.auth.register(this.name().trim(), this.email().trim(), this.password()).subscribe({
      next: () => void this.router.navigateByUrl('/'),
      error: (err: unknown) => {
        this.error.set(apiErrorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
