import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { PredictPage } from './predict';

describe('PredictPage', () => {
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [PredictPage],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('renders the dashboard title', () => {
    const fixture = TestBed.createComponent(PredictPage);
    fixture.detectChanges();
    expect((fixture.nativeElement as HTMLElement).querySelector('h1')?.textContent).toContain('Sentiment Prediction Dashboard');
  });

  it('rejects empty text without calling the API', () => {
    const fixture = TestBed.createComponent(PredictPage);
    fixture.componentInstance.submit();
    fixture.detectChanges();

    expect(fixture.componentInstance.error()).toContain('Enter some comment text');
    http.expectNone('/api/predictions');
  });

  it('posts the text to the PHP API and shows the saved result', () => {
    const fixture = TestBed.createComponent(PredictPage);
    const page = fixture.componentInstance;
    page.useExample('I am extremely proud and happy about this result!');
    page.submit();

    const req = http.expectOne('/api/predictions');
    expect(req.request.body).toEqual({ text: 'I am extremely proud and happy about this result!' });
    req.flush(
      {
        prediction: {
          id: 3, text: 'x', prediction: 'Positive', model: 'Linear SVM', created_at: '',
          scores: { Positive: 0.44, Negative: -0.88, Neutral: -0.87, Ambiguous: -0.96 },
        },
        disclaimer: 'Research prototype',
      },
      { status: 201, statusText: 'Created' },
    );
    fixture.detectChanges();

    const el = fixture.nativeElement as HTMLElement;
    expect(el.querySelector('[data-testid="prediction-label"]')?.textContent).toContain('Positive');
    expect(el.querySelectorAll('.scores li').length).toBe(4);
    expect(el.textContent).toContain('View saved record #3');
  });

  it('shows the API error message', () => {
    const fixture = TestBed.createComponent(PredictPage);
    fixture.componentInstance.text.set('hello');
    fixture.componentInstance.submit();
    http.expectOne('/api/predictions').flush(
      { error: 'The ML service is unavailable, please try again' },
      { status: 502, statusText: 'Bad Gateway' },
    );

    expect(fixture.componentInstance.error()).toContain('ML service is unavailable');
    expect(fixture.componentInstance.loading()).toBe(false);
  });
});
