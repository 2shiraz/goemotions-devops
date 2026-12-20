import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ApiService, apiErrorMessage } from '../core/api.service';
import { PredictionRecord } from '../core/models';
import { CLASSES, EXAMPLES, TEXT_MAX_LENGTH } from '../feature-schema';
import { ScoreBars } from '../shared/score-bars';

@Component({
  selector: 'app-predict',
  imports: [RouterLink, ScoreBars],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="page-head">
      <p class="eyebrow">GoEmotions · Linear SVM · TF-IDF</p>
      <h1>Sentiment Prediction Dashboard</h1>
      <p class="sub">Classifies a comment as {{ classes.join(' / ') }}. Every result is saved to your history.</p>
    </header>

    <form novalidate (submit)="submit($event)" class="card">
      <label for="text">Comment text</label>
      <textarea #textInput id="text" name="text" rows="5" required
                [attr.maxlength]="maxLength" placeholder="e.g. I am extremely proud and happy about this result!"
                [value]="text()" (input)="text.set(textInput.value)"></textarea>
      <div class="row">
        <span class="count">{{ charCount() }} / {{ maxLength }}</span>
        <button type="submit" [disabled]="loading()">{{ loading() ? 'Predicting…' : 'Predict sentiment' }}</button>
      </div>
      <div class="examples">
        <span>Try:</span>
        @for (example of examples; track example) {
          <button type="button" class="chip" (click)="useExample(example)">{{ example }}</button>
        }
      </div>
    </form>

    @if (error()) {
      <p class="error" role="alert">{{ error() }}</p>
    }

    @if (result(); as r) {
      <section class="card result" aria-live="polite" data-testid="prediction-result">
        <h2>Prediction</h2>
        <p class="label" [attr.data-label]="r.prediction" data-testid="prediction-label">{{ r.prediction }}</p>
        <h3>Decision scores</h3>
        <app-score-bars [scores]="r.scores" />
        <p class="disclaimer">{{ disclaimer() }}</p>
        <a [routerLink]="['/history', r.id]">View saved record #{{ r.id }}</a>
      </section>
    }
  `,
})
export class PredictPage {
  private api = inject(ApiService);

  readonly classes = CLASSES;
  readonly examples = EXAMPLES;
  readonly maxLength = TEXT_MAX_LENGTH;

  readonly text = signal('');
  readonly loading = signal(false);
  readonly error = signal('');
  readonly result = signal<PredictionRecord | null>(null);
  readonly disclaimer = signal('');
  readonly charCount = computed(() => this.text().length);

  useExample(example: string): void {
    this.text.set(example);
    this.error.set('');
    this.result.set(null);
  }

  submit(event?: Event): void {
    event?.preventDefault();
    this.error.set('');
    this.result.set(null);
    const value = this.text().trim();
    if (!value) {
      this.error.set('Enter some comment text.');
      return;
    }
    if (value.length > this.maxLength) {
      this.error.set(`Comment text must be at most ${this.maxLength} characters.`);
      return;
    }
    this.loading.set(true);
    this.api.createPrediction(value).subscribe({
      next: (res) => {
        this.result.set(res.prediction);
        this.disclaimer.set(res.disclaimer);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(apiErrorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
