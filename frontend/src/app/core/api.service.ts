import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { ConfigService } from './config.service';
import { Health, PredictionRecord, SentimentClass } from './models';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);
  private config = inject(ConfigService);

  private url(path: string): string {
    return `${this.config.apiBaseUrl}${path}`;
  }

  health(): Observable<Health> {
    return this.http.get<Health>(this.url('/health'));
  }

  classes(): Observable<{ classes: SentimentClass[]; count: number }> {
    return this.http.get<{ classes: SentimentClass[]; count: number }>(this.url('/catalog/classes'));
  }

  createPrediction(text: string): Observable<{ prediction: PredictionRecord; disclaimer: string }> {
    return this.http.post<{ prediction: PredictionRecord; disclaimer: string }>(this.url('/predictions'), { text });
  }

  predictions(): Observable<{ predictions: PredictionRecord[]; count: number }> {
    return this.http.get<{ predictions: PredictionRecord[]; count: number }>(this.url('/predictions'));
  }

  prediction(id: number | string): Observable<{ prediction: PredictionRecord }> {
    return this.http.get<{ prediction: PredictionRecord }>(this.url(`/predictions/${encodeURIComponent(id)}`));
  }
}

/** Turns an HTTP error from the PHP API into one readable message. */
export function apiErrorMessage(err: unknown): string {
  if (err instanceof HttpErrorResponse) {
    if (err.status === 0) {
      return 'Cannot reach the API. Is the backend running?';
    }
    const body = err.error as { error?: string; fields?: Record<string, string> } | null;
    const fields = body?.fields ? Object.values(body.fields).join(' ') : '';
    return [body?.error ?? `Request failed (HTTP ${err.status})`, fields].filter(Boolean).join(': ');
  }
  return 'Something went wrong.';
}
