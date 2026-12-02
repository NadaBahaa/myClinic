import { apiFetch } from '../api';

export interface AppSettings {
  reminderDaysBefore: number;
  currency: string;
  currencies: string[];
  eodReportEmails: string;
  clinicName: string;
  lowStockThreshold: number;
  mailFromAddress?: string;
  mailFromName?: string;
}

export const settingsService = {
  async get(): Promise<AppSettings> {
    return apiFetch<AppSettings>('/settings');
  },
  async update(data: Partial<AppSettings>): Promise<AppSettings> {
    return apiFetch<AppSettings>('/settings', { method: 'PUT', body: data });
  },
};
