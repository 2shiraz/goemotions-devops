import { ChangeDetectionStrategy, Component, OnInit, inject, input, signal } from '@angular/core';
import { DatePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService, apiErrorMessage } from '../core/api.service';
import { PredictionRecord } from '../core/models';
import { ScoreBars } from '../shared/score-bars';

@Component({
  selector: 'app-history-detail',
  imports: [DatePipe, RouterLink, ScoreBars],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <p><a routerLink="/history">← Back to history</a></p>
    @if (error()) {
      <p class="error" role="alert">{{ error() }}</p>
    } @else if (record(); as r) {
      <section class="card result" data-testid="history-detail">
        <h1>Prediction #{{ r.id }}</h1>
        <p class="label" [attr.data-label]="r.prediction">{{ r.prediction }}</p>
        <blockquote>{{ r.text }}</blockquote>
        <h3>Decision scores</h3>
        <app-score-bars [scores]="r.scores" />
        <p class="muted">{{ r.model ?? 'Unknown model' }} · {{ r.created_at | date: 'medium' }}</p>
      </section>
    } @else {
      <p class="muted">Loading…</p>
    }
  `,
})
export class HistoryDetailPage implements OnInit {
  private api = inject(ApiService);

  /** Route parameter :id (bound with withComponentInputBinding). */
  readonly id = input.required<string>();

  readonly record = signal<PredictionRecord | null>(null);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.prediction(this.id()).subscribe({
      next: (res) => this.record.set(res.prediction),
      error: (err: unknown) => this.error.set(apiErrorMessage(err)),
    });
  }
}
