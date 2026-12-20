import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/auth.guard';
import { CatalogPage } from './pages/catalog';
import { HistoryPage } from './pages/history';
import { HistoryDetailPage } from './pages/history-detail';
import { LoginPage } from './pages/login';
import { PredictPage } from './pages/predict';
import { RegisterPage } from './pages/register';

export const routes: Routes = [
  { path: '', component: PredictPage, canActivate: [authGuard], title: 'Predict · GoEmotions' },
  { path: 'login', component: LoginPage, canActivate: [guestGuard], title: 'Log in · GoEmotions' },
  { path: 'register', component: RegisterPage, canActivate: [guestGuard], title: 'Register · GoEmotions' },
  { path: 'history', component: HistoryPage, canActivate: [authGuard], title: 'History · GoEmotions' },
  { path: 'history/:id', component: HistoryDetailPage, canActivate: [authGuard], title: 'Prediction · GoEmotions' },
  { path: 'classes', component: CatalogPage, title: 'Classes · GoEmotions' },
  { path: '**', redirectTo: '' },
];
