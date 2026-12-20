import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { ActivatedRouteSnapshot, Router, RouterStateSnapshot, UrlTree, provideRouter } from '@angular/router';
import { authGuard, guestGuard } from './auth.guard';
import { SESSION_KEY } from './auth.service';

function run(guard: typeof authGuard, url = '/history') {
  return TestBed.runInInjectionContext(() =>
    guard({} as ActivatedRouteSnapshot, { url } as RouterStateSnapshot),
  );
}

describe('route guards', () => {
  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({ providers: [provideRouter([]), provideHttpClient()] });
  });
  afterEach(() => localStorage.clear());

  it('authGuard redirects visitors to /login with a return URL', () => {
    const result = run(authGuard);
    expect(result).toBeInstanceOf(UrlTree);
    expect(TestBed.inject(Router).serializeUrl(result as UrlTree)).toBe('/login?returnUrl=%2Fhistory');
  });

  it('authGuard lets logged-in users through and guestGuard sends them home', () => {
    localStorage.setItem(
      SESSION_KEY,
      JSON.stringify({ token: 'd'.repeat(64), user: { id: 1, name: 'U', email: 'u@x.com', created_at: '' } }),
    );
    expect(run(authGuard)).toBe(true);
    expect(TestBed.inject(Router).serializeUrl(run(guestGuard) as UrlTree)).toBe('/');
  });
});
