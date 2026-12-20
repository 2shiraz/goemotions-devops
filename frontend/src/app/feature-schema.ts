// Raw input schema for the GoEmotions sentiment model: ONE raw text field.
// Cleaning and TF-IDF happen in ml-service with the fitted objects saved from
// notebooks/Devops_Lab1.ipynb. The PHP API validates the same limit.
export const TEXT_MAX_LENGTH = 5000;

export const CLASSES = ['Positive', 'Negative', 'Neutral', 'Ambiguous'] as const;

export const EXAMPLES: string[] = [
  'I am extremely proud and happy about this result!',
  'This is disappointing and makes me angry.',
  'Wait, what does that even mean?',
  'The meeting is at 3pm on Thursday.',
];
