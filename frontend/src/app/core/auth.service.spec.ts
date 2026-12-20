import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { AuthService, SESSION_KEY } from './auth.service';

const user = { id: 7, name: 'Shiraz', email: 's@example.com', created_at: '2026-12-20T00:00:00+00:00' };
const token = 'b'.repeat(64);

describe('AuthService', () => {
  let service: AuthService;
  let http: HttpTestingController;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(AuthService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    http.verify();
    localStorage.clear();
  });

  it('starts logged out', () => {
    expect(service.isLoggedIn()).toBe(false);
    expect(service.token()).toBeNull();
  });

  it('stores the session after login', () => {
    let name = '';
    service.login('s@example.com', 'secret123').subscribe((u) => (name = u.name));

    const req = http.expectOne('/api/auth/login');
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ email: 's@example.com', password: 'secret123' });
    req.flush({ user, token });

    expect(name).toBe('Shiraz');
    expect(service.isLoggedIn()).toBe(true);
    expect(service.token()).toBe(token);
    expect(JSON.parse(localStorage.getItem(SESSION_KEY) ?? '{}').token).toBe(token);
  });

  it('stores the session after registration', () => {
    service.register('Shiraz', 's@example.com', 'secret123').subscribe();
    http.expectOne('/api/auth/register').flush({ user, token }, { status: 201, statusText: 'Created' });

    expect(service.user()?.email).toBe('s@example.com');
  });

  it('revokes the token and clears the session on logout', () => {
    service.login('s@example.com', 'secret123').subscribe();
    http.expectOne('/api/auth/login').flush({ user, token });

    service.logout();
    http.expectOne('/api/auth/logout').flush(null, { status: 204, statusText: 'No Content' });

    expect(service.isLoggedIn()).toBe(false);
    expect(localStorage.getItem(SESSION_KEY)).toBeNull();
  });

  it('ignores a corrupted stored session', () => {
    localStorage.setItem(SESSION_KEY, '{not json');
    TestBed.resetTestingModule();
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });

    expect(TestBed.inject(AuthService).isLoggedIn()).toBe(false);
  });
});
