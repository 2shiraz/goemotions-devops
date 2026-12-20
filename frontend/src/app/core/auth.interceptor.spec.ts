import { TestBed } from '@angular/core/testing';
import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { Router, provideRouter } from '@angular/router';
import { vi } from 'vitest';
import { authInterceptor } from './auth.interceptor';
import { AuthService, SESSION_KEY } from './auth.service';

const token = 'c'.repeat(64);

describe('authInterceptor', () => {
  let http: HttpClient;
  let controller: HttpTestingController;

  beforeEach(() => {
    localStorage.setItem(
      SESSION_KEY,
      JSON.stringify({ token, user: { id: 1, name: 'U', email: 'u@x.com', created_at: '' } }),
    );
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        provideHttpClient(withInterceptors([authInterceptor])),
        provideHttpClientTesting(),
      ],
    });
    http = TestBed.inject(HttpClient);
    controller = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    controller.verify();
    localStorage.clear();
  });

  it('adds the bearer token to API requests', () => {
    http.get('/api/predictions').subscribe();
    expect(controller.expectOne('/api/predictions').request.headers.get('Authorization')).toBe(`Bearer ${token}`);
  });

  it('does not send the token to other URLs', () => {
    http.get('config.json').subscribe();
    expect(controller.expectOne('config.json').request.headers.has('Authorization')).toBe(false);
  });

  it('logs out and redirects to /login on 401', () => {
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
    http.get('/api/predictions').subscribe({ error: () => undefined });
    controller.expectOne('/api/predictions').flush({ error: 'Authentication required' }, { status: 401, statusText: 'Unauthorized' });

    expect(TestBed.inject(AuthService).isLoggedIn()).toBe(false);
    expect(navigate).toHaveBeenCalledWith(['/login'], { queryParams: { expired: 1 } });
  });
});
