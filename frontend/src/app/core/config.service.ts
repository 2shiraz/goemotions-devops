import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

export interface RuntimeConfig {
  apiBaseUrl: string;
}

/**
 * Loads /config.json at startup. In Docker the file is written from the API_BASE_URL
 * environment variable, so the same image works locally, in CI and on EC2.
 */
@Injectable({ providedIn: 'root' })
export class ConfigService {
  private http = inject(HttpClient);
  private config: RuntimeConfig = { apiBaseUrl: '/api' };

  get apiBaseUrl(): string {
    return this.config.apiBaseUrl.replace(/\/+$/, '');
  }

  async load(): Promise<void> {
    try {
      const loaded = await firstValueFrom(this.http.get<Partial<RuntimeConfig>>('config.json'));
      if (typeof loaded?.apiBaseUrl === 'string' && loaded.apiBaseUrl.trim()) {
        this.config = { apiBaseUrl: loaded.apiBaseUrl.trim() };
      }
    } catch {
      // No config.json (e.g. unit tests): keep the same-origin default.
    }
  }
}
