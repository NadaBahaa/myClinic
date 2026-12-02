import { apiDownload, apiUpload } from '../api';

export type ExchangeEntity = 'patients' | 'doctors' | 'services' | 'materials' | 'sales';

export const dataExchangeService = {
  async template(entity: ExchangeEntity): Promise<{ blob: Blob; filename?: string }> {
    return apiDownload(`/data-exchange/${entity}/template`);
  },
  async export(entity: ExchangeEntity): Promise<{ blob: Blob; filename?: string }> {
    return apiDownload(`/data-exchange/${entity}/export`);
  },
  async import(
    entity: ExchangeEntity,
    file: File,
  ): Promise<{ created: number; updated: number; skipped: number; errors: string[] }> {
    const formData = new FormData();
    formData.append('file', file);
    return apiUpload(`/data-exchange/${entity}/import`, formData);
  },
};
