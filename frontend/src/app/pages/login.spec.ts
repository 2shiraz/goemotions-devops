import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { Router, provideRouter } from '@angular/router';
import { vi } from 'vitest';
import { LoginPage } from './login';

describe('LoginPage', () => {
  let http: HttpTestingController;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      imports: [LoginPage],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    http.verify();
    localStorage.clear();
  });

  it('logs in and goes to the dashboard', () => {
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigateByUrl').mockResolvedValue(true);
    const page = TestBed.createComponent(LoginPage).componentInstance;
    page.email.set('s@example.com');
    page.password.set('secret123');
    page.submit();

    http.expectOne('/api/auth/login').flush({
      token: 'e'.repeat(64),
      user: { id: 1, name: 'S', email: 's@example.com', created_at: '' },
    });
    expect(navigate).toHaveBeenCalledWith('/');
  });

  it('uses what the user typed, even right after the page renders', () => {
    const fixture = TestBed.createComponent(LoginPage);
    fixture.detectChanges();
    const el = fixture.nativeElement as HTMLElement;
    const type = (selector: string, value: string) => {
      const input = el.querySelector<HTMLInputElement>(selector)!;
      input.value = value;
      input.dispatchEvent(new Event('input'));
    };
    type('#email', 'typed@example.com');
    type('#password', 'typed-secret');
    el.querySelector('form')!.dispatchEvent(new Event('submit'));

    const req = http.expectOne('/api/auth/login');
    expect(req.request.body).toEqual({ email: 'typed@example.com', password: 'typed-secret' });
    req.flush({ error: 'Invalid email or password' }, { status: 401, statusText: 'Unauthorized' });
  });

  it('shows the error for wrong credentials', () => {
    const page = TestBed.createComponent(LoginPage).componentInstance;
    page.email.set('s@example.com');
    page.password.set('wrong');
    page.submit();

    http.expectOne('/api/auth/login').flush({ error: 'Invalid email or password' }, { status: 401, statusText: 'Unauthorized' });
    expect(page.error()).toBe('Invalid email or password');
  });
});
