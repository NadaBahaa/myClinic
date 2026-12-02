import { Download, FileSpreadsheet, Upload } from 'lucide-react';
import { toast } from 'sonner';
import { dataExchangeService, type ExchangeEntity } from '../../lib/services/dataExchangeService';
import { useClinicConfig } from '../../lib/i18n/LocaleContext';

function triggerDownload(blob: Blob, filename?: string, fallback = 'export.xlsx') {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename || fallback;
  a.click();
  URL.revokeObjectURL(url);
}

export default function SpreadsheetExchangeBar({
  entity,
  canImport = true,
  onImported,
}: {
  entity: ExchangeEntity;
  canImport?: boolean;
  onImported?: () => void;
}) {
  const { t } = useClinicConfig();

  const download = async (kind: 'template' | 'export') => {
    try {
      const { blob, filename } = kind === 'template'
        ? await dataExchangeService.template(entity)
        : await dataExchangeService.export(entity);
      triggerDownload(blob, filename, `${entity}-${kind}.xlsx`);
    } catch (e) {
      toast.error(e instanceof Error ? e.message : 'Download failed');
    }
  };

  const handleImport = async (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    try {
      const result = await dataExchangeService.import(entity, file);
      toast.success(`Import: ${result.created} created, ${result.updated} updated, ${result.skipped} skipped`);
      if (result.errors?.length) {
        toast.error(result.errors.slice(0, 3).join('\n'));
      }
      onImported?.();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : 'Import failed');
    }
  };

  return (
    <div className="flex flex-wrap items-center gap-2">
      <button
        type="button"
        onClick={() => download('template')}
        className="flex items-center gap-1.5 px-3 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        <FileSpreadsheet className="w-4 h-4" />
        {t('import.template')}
      </button>
      <button
        type="button"
        onClick={() => download('export')}
        className="flex items-center gap-1.5 px-3 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        <Download className="w-4 h-4" />
        {t('import.export')}
      </button>
      {canImport && (
        <label className="flex items-center gap-1.5 px-3 py-2 text-sm bg-white border border-pink-200 text-pink-700 rounded-lg hover:bg-pink-50 cursor-pointer">
          <Upload className="w-4 h-4" />
          {t('import.import')}
          <input type="file" accept=".xlsx,.xls,.csv" className="sr-only" onChange={handleImport} />
        </label>
      )}
    </div>
  );
}
