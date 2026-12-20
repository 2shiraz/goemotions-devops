import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { App } from './app';
import { SESSION_KEY } from './core/auth.service';

describe('App shell', () => {
  afterEach(() => localStorage.clear());

  function render() {
    TestBed.configureTestingModule({
      imports: [App],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    const fixture = TestBed.createComponent(App);
    fixture.detectChanges();
    return fixture.nativeElement as HTMLElement;
  }

  it('shows login and register links to visitors', () => {
    const text = render().querySelector('nav')?.textContent ?? '';
    expect(text).toContain('Log in');
    expect(text).toContain('Register');
    expect(text).not.toContain('History');
  });

  it('shows the user name and private links when logged in', () => {
    localStorage.setItem(
      SESSION_KEY,
      JSON.stringify({ token: 'a'.repeat(64), user: { id: 1, name: 'Shiraz', email: 's@x.com', created_at: '' } }),
    );
    const el = render();
    expect(el.querySelector('[data-testid="current-user"]')?.textContent).toContain('Shiraz');
    expect(el.querySelector('nav')?.textContent).toContain('History');
  });
});
