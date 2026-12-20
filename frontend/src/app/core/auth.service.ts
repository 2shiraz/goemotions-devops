import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Observable, map, tap } from 'rxjs';
import { ConfigService } from './config.service';
import { AuthResponse, User } from './models';

export const SESSION_KEY = 'goemotions.session';

interface Session {
  token: string;
  user: User;
}

function readSession(): Session | null {
  try {
    const raw = localStorage.getItem(SESSION_KEY);
    const parsed = raw ? (JSON.parse(raw) as Partial<Session>) : null;
    return parsed?.token && parsed.user ? { token: parsed.token, user: parsed.user } : null;
  } catch {
    return null;
  }
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private http = inject(HttpClient);
  private config = inject(ConfigService);
  private session = signal<Session | null>(readSession());

  readonly user = computed(() => this.session()?.user ?? null);
  readonly isLoggedIn = computed(() => this.session() !== null);

  token(): string | null {
    return this.session()?.token ?? null;
  }

  login(email: string, password: string): Observable<User> {
    return this.http
      .post<AuthResponse>(`${this.config.apiBaseUrl}/auth/login`, { email, password })
      .pipe(tap((res) => this.store(res)), map((res) => res.user));
  }

  register(name: string, email: string, password: string): Observable<User> {
    return this.http
      .post<AuthResponse>(`${this.config.apiBaseUrl}/auth/register`, { name, email, password })
      .pipe(tap((res) => this.store(res)), map((res) => res.user));
  }

  logout(): void {
    if (this.token()) {
      // Revoke the token on the server; the local session is cleared either way.
      this.http.post(`${this.config.apiBaseUrl}/auth/logout`, null).subscribe({ error: () => undefined });
    }
    this.clear();
  }

  clear(): void {
    localStorage.removeItem(SESSION_KEY);
    this.session.set(null);
  }

  private store(res: AuthResponse): void {
    const session = { token: res.token, user: res.user };
    localStorage.setItem(SESSION_KEY, JSON.stringify(session));
    this.session.set(session);
  }
}
