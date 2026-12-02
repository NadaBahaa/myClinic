import { useState, useEffect } from 'react';
import { Info, Save } from 'lucide-react';
import { toast } from 'sonner';
import { settingsService } from '../../lib/services/settingsService';
import LanguageSwitcher from './LanguageSwitcher';
import { useClinicConfig } from '../../lib/i18n/LocaleContext';
import { useAuth } from '../App';

export default function SettingsView() {
  const { user } = useAuth();
  const { t, refreshSettings } = useClinicConfig();
  const [reminderDays, setReminderDays] = useState(2);
  const [currency, setCurrency] = useState('EGP');
  const [currencies, setCurrencies] = useState<string[]>(['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP']);
  const [eodEmails, setEodEmails] = useState('');
  const [clinicName, setClinicName] = useState('Beauty Clinic');
  const [lowStockThreshold, setLowStockThreshold] = useState(5);
  const [mailFrom, setMailFrom] = useState({ address: '', name: '' });
  const [saving, setSaving] = useState(false);
  const isAdmin = user?.role === 'admin' || user?.role === 'superadmin';

  useEffect(() => {
    settingsService.get().then((s) => {
      setReminderDays(s.reminderDaysBefore);
      setCurrency(s.currency);
      setCurrencies(s.currencies?.length ? s.currencies : ['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP']);
      setEodEmails(s.eodReportEmails || '');
      setClinicName(s.clinicName || 'Beauty Clinic');
      setLowStockThreshold(s.lowStockThreshold ?? 5);
      setMailFrom({ address: s.mailFromAddress || '', name: s.mailFromName || '' });
    }).catch(() => {});
  }, []);

  const save = () => {
    setSaving(true);
    settingsService.update({
      reminderDaysBefore: reminderDays,
      currency,
      eodReportEmails: eodEmails,
      clinicName,
      lowStockThreshold,
    })
      .then(() => {
        toast.success('Settings saved');
        void refreshSettings();
      })
      .catch(() => toast.error('Failed to save'))
      .finally(() => setSaving(false));
  };

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-2xl text-gray-900 mb-1">{t('nav.settings', 'Settings')}</h1>
        <p className="text-gray-600">System configuration</p>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-xl">
        <h3 className="text-lg font-medium text-gray-900 mb-2">{t('settings.language')}</h3>
        <LanguageSwitcher />
      </div>

      {isAdmin && (
        <>
          <div className="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-xl">
            <h3 className="text-lg font-medium text-gray-900 mb-2">{t('settings.currency')}</h3>
            <p className="text-sm text-gray-600 mb-4">Only admins can change the clinic currency. It is used on payments, sales, and reports.</p>
            <select
              value={currency}
              onChange={(e) => setCurrency(e.target.value)}
              className="border border-gray-300 rounded-lg px-3 py-2"
            >
              {currencies.map((c) => (
                <option key={c} value={c}>{c}</option>
              ))}
            </select>
          </div>

          <div className="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-xl">
            <h3 className="text-lg font-medium text-gray-900 mb-2">{t('settings.eod')}</h3>
            <p className="text-sm text-gray-600 mb-4">
              <strong>To:</strong> comma-separated recipient addresses below (stored as setting <code className="text-xs bg-gray-100 px-1">eod_report_emails</code>).
              {' '}A job runs daily at 22:00 (<code className="text-xs bg-gray-100 px-1">php artisan reports:end-of-day</code>).
            </p>
            <p className="text-sm text-gray-600 mb-4">
              <strong>From:</strong> {mailFrom.name || 'Clinic'} &lt;{mailFrom.address || 'not set'}&gt;
              {' '}— set in <code className="text-xs bg-gray-100 px-1">backend/.env</code> as <code className="text-xs bg-gray-100 px-1">MAIL_FROM_NAME</code> / <code className="text-xs bg-gray-100 px-1">MAIL_FROM_ADDRESS</code>.
            </p>
            <input
              type="text"
              value={eodEmails}
              onChange={(e) => setEodEmails(e.target.value)}
              placeholder="owner@clinic.com, finance@clinic.com"
              className="w-full border border-gray-300 rounded-lg px-3 py-2 mb-3"
            />
            <label className="block text-sm text-gray-600 mb-1">Clinic name on the report</label>
            <input
              type="text"
              value={clinicName}
              onChange={(e) => setClinicName(e.target.value)}
              className="w-full border border-gray-300 rounded-lg px-3 py-2"
            />
          </div>

          <div className="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-xl">
            <h3 className="text-lg font-medium text-gray-900 mb-2">Low stock alerts</h3>
            <p className="text-sm text-gray-600 mb-4">
              When a material&apos;s stock falls to this number or below, admins and relevant doctors get an in-app alert.
            </p>
            <div className="flex items-center gap-3">
              <input
                type="number"
                min={0}
                max={10000}
                value={lowStockThreshold}
                onChange={(e) => setLowStockThreshold(Number(e.target.value) || 0)}
                className="border border-gray-300 rounded-lg px-3 py-2 w-24"
              />
              <span className="text-sm text-gray-600">units (threshold)</span>
            </div>
          </div>
        </>
      )}

      {isAdmin && (
      <div className="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-md">
        <h3 className="text-lg font-medium text-gray-900 mb-2">Appointment reminders</h3>
        <p className="text-sm text-gray-600 mb-4">Remind on the same day, 1 day before, or 2 days before. The window runs from today through the lead time you pick, and each appointment is reminded once. Email is sent automatically every day at 09:00 (<code className="text-xs bg-gray-100 px-1">php artisan reminders:send</code>).</p>
        <div className="flex items-center gap-3">
          <select
            value={reminderDays}
            onChange={(e) => setReminderDays(Number(e.target.value))}
            className="border border-gray-300 rounded-lg px-3 py-2"
          >
            <option value={0}>Same day</option>
            <option value={1}>1 day before</option>
            <option value={2}>1 to 2 days before or same day</option>
          </select>
        </div>
      </div>
      )}

      {isAdmin && (
        <button
          disabled={saving}
          onClick={save}
          className="flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 mb-6"
        >
          <Save className="w-4 h-4" />
          Save
        </button>
      )}

      <div className="bg-blue-50 border border-blue-200 rounded-xl p-6">
        <div className="flex items-start gap-3">
          <Info className="w-6 h-6 text-blue-600 flex-shrink-0 mt-1" />
          <div>
            <h3 className="text-lg text-blue-900 mb-2">Permissions Moved to User Management</h3>
            <p className="text-blue-800 mb-4">
              Tab visibility and permissions are now managed on a per-user basis. You can configure what each user can access by going to the <strong>Users</strong> tab.
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
