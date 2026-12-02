import { useClinicConfig } from '../../lib/i18n/LocaleContext';

export default function LanguageSwitcher({ compact = false }: { compact?: boolean }) {
  const { locale, setLocale, t } = useClinicConfig();

  return (
    <div className={`flex items-center gap-2 ${compact ? '' : 'mt-3'}`}>
      {!compact && <span className="text-xs text-gray-500">{t('settings.language')}</span>}
      <div className="inline-flex rounded-lg border border-gray-200 overflow-hidden">
        <button
          type="button"
          onClick={() => void setLocale('en')}
          className={`px-2 py-1 text-xs ${locale === 'en' ? 'bg-pink-600 text-white' : 'bg-white text-gray-700'}`}
        >
          EN
        </button>
        <button
          type="button"
          onClick={() => void setLocale('ar')}
          className={`px-2 py-1 text-xs ${locale === 'ar' ? 'bg-pink-600 text-white' : 'bg-white text-gray-700'}`}
        >
          العربية
        </button>
      </div>
    </div>
  );
}
