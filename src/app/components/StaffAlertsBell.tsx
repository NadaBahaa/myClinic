import { useCallback, useEffect, useState } from 'react';
import { Bell, Package, X, CheckCheck } from 'lucide-react';
import { toast } from 'sonner';
import { staffNotificationService, type StaffNotification } from '../../lib/services/staffNotificationService';

export default function StaffAlertsBell() {
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState<StaffNotification[]>([]);
  const [loading, setLoading] = useState(false);

  const load = useCallback(() => {
    setLoading(true);
    staffNotificationService
      .list()
      .then(setItems)
      .catch(() => toast.error('Failed to load alerts'))
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    load();
    const id = window.setInterval(load, 60_000);
    return () => window.clearInterval(id);
  }, [load]);

  const unread = items.filter((n) => !n.readAt).length;
  const lowStock = items.filter((n) => n.type === 'low_stock');

  const markAll = async () => {
    try {
      await staffNotificationService.markAllRead();
      load();
    } catch {
      toast.error('Could not mark alerts as read');
    }
  };

  const markOne = async (id: string) => {
    try {
      await staffNotificationService.markRead(id);
      load();
    } catch {
      /* ignore */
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
        aria-label="Staff alerts"
      >
        <Bell className="w-5 h-5 text-gray-700" />
        {unread > 0 && (
          <span className="absolute -top-1 -right-1 min-w-[1.1rem] h-[1.1rem] px-1 bg-red-500 text-white text-[10px] rounded-full flex items-center justify-center">
            {unread > 9 ? '9+' : unread}
          </span>
        )}
      </button>

      {open && (
        <div className="fixed inset-0 bg-black/40 z-50 flex items-end md:items-start md:justify-end p-0 md:p-6">
          <div className="bg-white w-full md:w-[420px] max-h-[85vh] md:rounded-xl shadow-xl flex flex-col">
            <div className="p-4 border-b border-gray-200 flex items-center justify-between">
              <div>
                <h2 className="text-lg font-medium text-gray-900">Staff alerts</h2>
                <p className="text-xs text-gray-500">
                  Low stock and clinical notices ({unread} unread)
                </p>
              </div>
              <div className="flex items-center gap-1">
                {unread > 0 && (
                  <button
                    type="button"
                    onClick={markAll}
                    className="p-2 text-gray-600 hover:bg-gray-100 rounded-lg"
                    title="Mark all read"
                  >
                    <CheckCheck className="w-5 h-5" />
                  </button>
                )}
                <button type="button" onClick={() => setOpen(false)} className="p-2 hover:bg-gray-100 rounded-lg">
                  <X className="w-5 h-5" />
                </button>
              </div>
            </div>

            <div className="flex-1 overflow-auto p-4 space-y-3">
              {loading && items.length === 0 ? (
                <p className="text-sm text-gray-500 text-center py-8">Loading…</p>
              ) : items.length === 0 ? (
                <div className="text-center py-10 text-gray-500">
                  <Bell className="w-10 h-10 mx-auto mb-2 text-gray-300" />
                  <p>No staff alerts yet</p>
                </div>
              ) : (
                items.map((n) => (
                  <button
                    key={n.id}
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
                ))
              )}
            </div>

            {lowStock.length > 0 && (
              <div className="px-4 py-2 border-t border-gray-100 text-xs text-amber-700 bg-amber-50/80">
                {lowStock.filter((n) => !n.readAt).length} unread low-stock alert(s)
              </div>
            )}
          </div>
        </div>
      )}
    </>
  );
}
