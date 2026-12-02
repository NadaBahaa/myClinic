import { useCallback, useEffect, useState } from 'react';
import { Bell, Package, X, CheckCheck, Send, Calendar, User } from 'lucide-react';
import { toast } from 'sonner';
import { staffNotificationService, type StaffNotification } from '../../lib/services/staffNotificationService';
import { notificationService, type PendingReminder } from '../../lib/services/notificationService';
import { settingsService } from '../../lib/services/settingsService';

function reminderWindowLabel(days: number): string {
  if (days <= 0) return 'Same-day appointments';
  if (days === 1) return 'Today or 1 day ahead';
  return 'Today through 2 days ahead';
}

export default function StaffAlertsBell() {
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState<StaffNotification[]>([]);
  const [pending, setPending] = useState<PendingReminder[]>([]);
  const [reminderDays, setReminderDays] = useState(2);
  const [loadingAlerts, setLoadingAlerts] = useState(false);
  const [loadingReminders, setLoadingReminders] = useState(false);
  const [sending, setSending] = useState(false);

  const loadAlerts = useCallback(() => {
    setLoadingAlerts(true);
    staffNotificationService
      .list()
      .then(setItems)
      .catch(() => toast.error('Failed to load alerts'))
      .finally(() => setLoadingAlerts(false));
  }, []);

  const loadReminders = useCallback(() => {
    setLoadingReminders(true);
    notificationService
      .getPending()
      .then(setPending)
      .catch(() => toast.error('Failed to load reminders'))
      .finally(() => setLoadingReminders(false));
  }, []);

  const load = useCallback(() => {
    loadAlerts();
    loadReminders();
  }, [loadAlerts, loadReminders]);

  useEffect(() => {
    load();
    settingsService.get().then((s) => setReminderDays(s.reminderDaysBefore)).catch(() => {});
    const id = window.setInterval(load, 60_000);
    return () => window.clearInterval(id);
  }, [load]);

  const unread = items.filter((n) => !n.readAt).length;
  const lowStock = items.filter((n) => n.type === 'low_stock');
  const badgeCount = unread + pending.length;

  const markAll = async () => {
    try {
      await staffNotificationService.markAllRead();
      loadAlerts();
    } catch {
      toast.error('Could not mark alerts as read');
    }
  };

  const markOne = async (id: string) => {
    try {
      await staffNotificationService.markRead(id);
      loadAlerts();
    } catch {
      /* ignore */
    }
  };

  const sendAllReminders = async () => {
    if (pending.length === 0) return;
    setSending(true);
    try {
      const res = await notificationService.sendReminders();
      toast.success(
        `${res.sent} reminder(s) sent`,
        res.failed > 0 ? { description: `${res.failed} failed` } : undefined,
      );
      loadReminders();
    } catch {
      toast.error('Failed to send reminders');
    } finally {
      setSending(false);
    }
  };

  return (
    <>
      <button
        type="button"
        onClick={() => {
          setOpen(true);
          load();
        }}
        className="relative p-3 bg-white rounded-full shadow-lg hover:shadow-xl transition-shadow border border-gray-200"
        aria-label="Alerts"
      >
        <Bell className="w-5 h-5 text-gray-700" />
        {badgeCount > 0 && (
          <span className="absolute -top-1 -right-1 min-w-[1.1rem] h-[1.1rem] px-1 bg-red-500 text-white text-[10px] rounded-full flex items-center justify-center">
            {badgeCount > 9 ? '9+' : badgeCount}
          </span>
        )}
      </button>

      {open && (
        <div className="fixed inset-0 bg-black/40 z-50 flex items-end md:items-start md:justify-end p-0 md:p-6">
          <div className="bg-white w-full md:w-[440px] max-h-[85vh] md:rounded-xl shadow-xl flex flex-col">
            <div className="p-4 border-b border-gray-200 flex items-center justify-between">
              <div>
                <h2 className="text-lg font-medium text-gray-900">Alerts</h2>
                <p className="text-xs text-gray-500">
                  Patient reminders and stock notices
                </p>
              </div>
              <div className="flex items-center gap-1">
                {unread > 0 && (
                  <button
                    type="button"
                    onClick={markAll}
                    className="p-2 text-gray-600 hover:bg-gray-100 rounded-lg"
                    title="Mark all stock alerts read"
                  >
                    <CheckCheck className="w-5 h-5" />
                  </button>
                )}
                <button type="button" onClick={() => setOpen(false)} className="p-2 hover:bg-gray-100 rounded-lg">
                  <X className="w-5 h-5" />
                </button>
              </div>
            </div>

            <div className="flex-1 overflow-auto">
              {/* Section 1: Patient reminders */}
              <section className="p-4 border-b border-gray-100">
                <div className="flex items-start justify-between gap-3 mb-3">
                  <div>
                    <h3 className="text-sm font-semibold text-gray-900">Patient reminders</h3>
                    <p className="text-xs text-gray-500 mt-0.5">
                      Upcoming appointments ({reminderWindowLabel(reminderDays)})
                    </p>
                  </div>
                  {pending.length > 0 && (
                    <button
                      type="button"
                      disabled={sending}
                      onClick={sendAllReminders}
                      className="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-pink-600 text-white rounded-lg hover:bg-pink-700 disabled:opacity-50"
                    >
                      <Send className="w-3.5 h-3.5" />
                      {sending ? 'Sending…' : `Send all (${pending.length})`}
                    </button>
                  )}
                </div>

                {loadingReminders && pending.length === 0 ? (
                  <p className="text-sm text-gray-500 text-center py-6">Loading…</p>
                ) : pending.length === 0 ? (
                  <div className="text-center py-6 text-gray-500">
                    <Send className="w-8 h-8 mx-auto mb-2 text-gray-300" />
                    <p className="text-sm">No upcoming patients to remind</p>
                  </div>
                ) : (
                  <ul className="space-y-2">
                    {pending.map((p) => (
                      <li
                        key={p.id}
                        className="p-3 rounded-lg border border-blue-100 bg-blue-50/70 text-left"
                      >
                        <div className="flex items-center gap-2 mb-1">
                          <User className="w-3.5 h-3.5 text-blue-700 shrink-0" />
                          <p className="text-sm font-medium text-gray-900 truncate">{p.patientName}</p>
                        </div>
                        <div className="flex items-center gap-2 text-xs text-gray-600">
                          <Calendar className="w-3.5 h-3.5 shrink-0" />
                          <span>
                            {p.date} at {p.startTime}
                          </span>
                        </div>
                        <p className="text-xs text-gray-500 mt-1 truncate">
                          {p.doctorName}
                          {p.services ? ` · ${p.services}` : ''}
                        </p>
                      </li>
                    ))}
                  </ul>
                )}
              </section>

              {/* Section 2: Low stock & clinical */}
              <section className="p-4">
                <div className="mb-3">
                  <h3 className="text-sm font-semibold text-gray-900">Low stock & clinical</h3>
                  <p className="text-xs text-gray-500 mt-0.5">
                    Inventory and clinical notices ({unread} unread)
                  </p>
                </div>

                {loadingAlerts && items.length === 0 ? (
                  <p className="text-sm text-gray-500 text-center py-6">Loading…</p>
                ) : items.length === 0 ? (
                  <div className="text-center py-6 text-gray-500">
                    <Package className="w-8 h-8 mx-auto mb-2 text-gray-300" />
                    <p className="text-sm">No stock or clinical alerts</p>
                  </div>
                ) : (
                  <ul className="space-y-2">
                    {items.map((n) => (
                      <li key={n.id}>
                        <button
                          type="button"
                          onClick={() => {
                            if (!n.readAt) void markOne(n.id);
                          }}
                          className={`w-full text-left p-3 rounded-lg border ${
                            n.readAt ? 'border-gray-100 bg-white' : 'border-amber-200 bg-amber-50'
                          }`}
                        >
                          <div className="flex gap-2">
                            {n.type === 'low_stock' ? (
                              <Package className="w-4 h-4 text-amber-600 mt-0.5 flex-shrink-0" />
                            ) : (
                              <Bell className="w-4 h-4 text-pink-600 mt-0.5 flex-shrink-0" />
                            )}
                            <div className="min-w-0">
                              <p className="text-sm font-medium text-gray-900">{n.title}</p>
                              {n.body && <p className="text-xs text-gray-600 mt-1">{n.body}</p>}
                              {n.type === 'low_stock' && n.data?.stockLeft != null && (
                                <p className="text-xs text-amber-700 mt-1">
                                  Left: {n.data.stockLeft}
                                  {n.data.unit ? ` ${n.data.unit}` : ''}
                                  {n.data.threshold != null ? ` · threshold ${n.data.threshold}` : ''}
                                </p>
                              )}
                              {n.createdAt && (
                                <p className="text-[11px] text-gray-400 mt-1">
                                  {new Date(n.createdAt).toLocaleString()}
                                </p>
                              )}
                            </div>
                          </div>
                        </button>
                      </li>
                    ))}
                  </ul>
                )}

                {lowStock.length > 0 && (
                  <p className="mt-3 text-xs text-amber-700">
                    {lowStock.filter((n) => !n.readAt).length} unread low-stock alert(s)
                  </p>
                )}
              </section>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
