import { ChangeDetectionStrategy, Component, OnInit, inject, signal } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { ApiService, apiErrorMessage } from '../core/api.service';
import { SentimentClass } from '../core/models';

@Component({
  selector: 'app-catalog',
  imports: [DecimalPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1>Sentiment classes</h1>
    <p class="sub">The model groups the 28 GoEmotions emotions into four classes.</p>
    @if (error()) {
      <p class="error" role="alert">{{ error() }}</p>
    }
    <div class="grid" data-testid="catalog">
      @for (c of classes(); track c.name) {
        <article class="card">
          <h2 class="label small" [attr.data-label]="c.name">{{ c.name }}</h2>
          <p>{{ c.description }}</p>
          <p class="muted">{{ c.dataset_rows | number }} training annotations</p>
          <div class="examples">
            @for (e of c.emotions; track e) {
              <span class="chip static">{{ e }}</span>
            }
          </div>
        </article>
      }
    </div>
  `,
})
export class CatalogPage implements OnInit {
  private api = inject(ApiService);

  readonly classes = signal<SentimentClass[]>([]);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.classes().subscribe({
      next: (res) => this.classes.set(res.classes),
      error: (err: unknown) => this.error.set(apiErrorMessage(err)),
    });
  }
}
