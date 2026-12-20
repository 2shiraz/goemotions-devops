import { ChangeDetectionStrategy, Component, OnInit, inject, signal } from '@angular/core';
import { DatePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService, apiErrorMessage } from '../core/api.service';
import { PredictionRecord } from '../core/models';

@Component({
  selector: 'app-history',
  imports: [DatePipe, RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1>Prediction history</h1>
    @if (error()) {
      <p class="error" role="alert">{{ error() }}</p>
    } @else if (loading()) {
      <p class="muted">Loading…</p>
    } @else if (records().length === 0) {
      <p class="card muted">No predictions yet. <a routerLink="/">Make your first one</a>.</p>
    } @else {
      <table class="card table" data-testid="history-table">
        <thead>
          <tr><th scope="col">#</th><th scope="col">Date</th><th scope="col">Sentiment</th><th scope="col">Text</th></tr>
        </thead>
        <tbody>
          @for (r of records(); track r.id) {
            <tr>
              <td><a [routerLink]="['/history', r.id]">{{ r.id }}</a></td>
              <td>{{ r.created_at | date: 'medium' }}</td>
              <td><span class="pill" [attr.data-label]="r.prediction">{{ r.prediction }}</span></td>
              <td class="excerpt">{{ r.text }}</td>
            </tr>
          }
        </tbody>
      </table>
    }
  `,
})
export class HistoryPage implements OnInit {
  private api = inject(ApiService);

  readonly records = signal<PredictionRecord[]>([]);
  readonly loading = signal(true);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.predictions().subscribe({
      next: (res) => {
        this.records.set(res.predictions);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(apiErrorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
