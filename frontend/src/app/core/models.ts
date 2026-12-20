export interface User {
  id: number;
  name: string;
  email: string;
  created_at: string;
}

export interface AuthResponse {
  user: User;
  token: string;
}

export interface PredictionRecord {
  id: number;
  text: string;
  prediction: string;
  // LinearSVC decision scores per class (higher = more confident), NOT probabilities.
  scores: Record<string, number>;
  model: string | null;
  created_at: string;
}

export interface SentimentClass {
  name: string;
  description: string;
  emotions: string[];
  dataset_rows: number;
}

export interface Health {
  status: string;
  service: string;
  version: string;
  database: string;
  ml_service: string;
}
