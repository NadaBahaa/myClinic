import { apiFetch, unwrapLaravelData } from '../api';

export type StaffNotification = {
  id: string;
  type: string;
  title: string;
  body?: string | null;
  data?: {
    sessionId?: string;
    patientFileId?: string;
    patientId?: string;
    patientName?: string;
    doctorId?: string;
    doctorName?: string;
    appointmentId?: string;
    materialId?: string;
    materialName?: string;
    stockLeft?: number;
    threshold?: number;
    unit?: string;
  };
  readAt?: string | null;
  createdAt?: string;
};

export const staffNotificationService = {
  async list(): Promise<StaffNotification[]> {
    const raw = await apiFetch<unknown>('/staff-notifications');
    const list = unwrapLaravelData<StaffNotification[]>(raw);
    return Array.isArray(list) ? list : [];
  },
  async markRead(id: string): Promise<void> {
    await apiFetch(`/staff-notifications/${id}/read`, { method: 'PUT' });
  },
  async markAllRead(): Promise<void> {
    await apiFetch('/staff-notifications/read-all', { method: 'PUT' });
  },
};
