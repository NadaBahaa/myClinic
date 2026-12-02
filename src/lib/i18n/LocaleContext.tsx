import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useAuthStore } from '../stores/authStore';
import { authService } from '../services/authService';
import { settingsService, type AppSettings } from '../services/settingsService';
import { translate, type Locale } from './translations';

type ClinicConfig = {
  locale: Locale;
  setLocale: (locale: Locale) => Promise<void>;
  t: (key: string, fallback?: string) => string;
  dir: 'ltr' | 'rtl';
  currency: string;
  settings: AppSettings | null;
  refreshSettings: () => Promise<void>;
};

const ClinicConfigContext = createContext<ClinicConfig | null>(null);

function readStoredLocale(): Locale {
  const stored = localStorage.getItem('beauty_clinic_locale');
  return stored === 'ar' ? 'ar' : 'en';
}

export function ClinicConfigProvider({ children }: { children: ReactNode }) {
  const user = useAuthStore((s) => s.user);
  const setUser = useAuthStore((s) => s.setUser);
  const [locale, setLocaleState] = useState<Locale>(user?.locale ?? readStoredLocale());
  const [settings, setSettings] = useState<AppSettings | null>(null);

  useEffect(() => {
    if (user?.locale === 'ar' || user?.locale === 'en') {
      setLocaleState(user.locale);
      localStorage.setItem('beauty_clinic_locale', user.locale);
    }
  }, [user?.locale]);

  useEffect(() => {
    document.documentElement.lang = locale;
    document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
  }, [locale]);

  const refreshSettings = async () => {
    try {
      const next = await settingsService.get();
      setSettings(next);
    } catch {
      /* guest pages */
    }
  };

  useEffect(() => {
    if (user) {
      void refreshSettings();
    }
  }, [user?.id]);

  const setLocale = async (next: Locale) => {
    setLocaleState(next);
    localStorage.setItem('beauty_clinic_locale', next);
    if (user) {
      try {
        await authService.updateLocale(next);
        setUser({ ...user, locale: next });
      } catch {
        /* keep local choice */
      }
    }
  };

  const value = useMemo<ClinicConfig>(
    () => ({
      locale,
      setLocale,
      t: (key, fallback) => translate(locale, key, fallback),
      dir: locale === 'ar' ? 'rtl' : 'ltr',
      currency: settings?.currency ?? 'EGP',
      settings,
      refreshSettings,
    }),
    [locale, settings, user],
  );

  return <ClinicConfigContext.Provider value={value}>{children}</ClinicConfigContext.Provider>;
}

export function useClinicConfig(): ClinicConfig {
  const ctx = useContext(ClinicConfigContext);
  if (!ctx) {
    return {
      locale: 'en',
      setLocale: async () => undefined,
      t: (key, fallback) => translate('en', key, fallback),
      dir: 'ltr',
      currency: 'EGP',
      settings: null,
      refreshSettings: async () => undefined,
    };
  }
  return ctx;
}
