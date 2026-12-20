import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';

/** Horizontal bars for the per-class LinearSVC decision scores. */
@Component({
  selector: 'app-score-bars',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <ul class="scores">
      @for (s of ranked(); track s.label) {
        <li>
          <span class="name">{{ s.label }}</span>
          <span class="bar"><span [style.width.%]="width(s.score)" [attr.data-label]="s.label"></span></span>
          <span class="value">{{ s.score.toFixed(3) }}</span>
        </li>
      }
    </ul>
  `,
})
export class ScoreBars {
  readonly scores = input.required<Record<string, number>>();

  readonly ranked = computed(() =>
    Object.entries(this.scores())
      .map(([label, score]) => ({ label, score }))
      .sort((a, b) => b.score - a.score),
  );

  width(score: number): number {
    // Map decision scores (roughly -2..+2) to a 4–100% bar, for display only.
    return Math.max(4, Math.min(100, ((score + 2) / 4) * 100));
  }
}
