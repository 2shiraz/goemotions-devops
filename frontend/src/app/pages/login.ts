import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { apiErrorMessage } from '../core/api.service';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-login',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="card narrow">
      <h1>Log in</h1>
      @if (expired) {
        <p class="notice">Your session expired. Please log in again.</p>
      }
      <form novalidate (submit)="submit($event)">
        <label for="email">Email</label>
        <input #emailInput id="email" name="email" type="email" autocomplete="email" required
               [value]="email()" (input)="email.set(emailInput.value)" />
        <label for="password">Password</label>
        <input #passwordInput id="password" name="password" type="password" autocomplete="current-password" required
               [value]="password()" (input)="password.set(passwordInput.value)" />
        @if (error()) {
          <p class="error" role="alert">{{ error() }}</p>
        }
        <button type="submit" [disabled]="loading()">{{ loading() ? 'Logging in…' : 'Log in' }}</button>
      </form>
      <p class="muted">No account? <a routerLink="/register">Create one</a></p>
    </section>
  `,
})
export class LoginPage {
  private auth = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  readonly expired = this.route.snapshot.queryParamMap.has('expired');
  readonly email = signal('');
  readonly password = signal('');
  readonly loading = signal(false);
  readonly error = signal('');

  submit(event?: Event): void {
    event?.preventDefault();
    if (!this.email().trim() || !this.password()) {
      this.error.set('Enter your email and password.');
      return;
    }
    this.loading.set(true);
    this.error.set('');
    this.auth.login(this.email().trim(), this.password()).subscribe({
      next: () => void this.router.navigateByUrl(this.route.snapshot.queryParamMap.get('returnUrl') || '/'),
      error: (err: unknown) => {
        this.error.set(apiErrorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
