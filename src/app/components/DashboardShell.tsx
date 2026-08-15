import { useEffect, useId, type ReactNode } from 'react';
import { Menu, X } from 'lucide-react';

interface DashboardShellProps {
  /** Brand / user block at top of sidebar */
  header: ReactNode;
  /** Nav links + logout */
  sidebar: ReactNode;
  children: ReactNode;
  /** When true, sidebar is open on mobile */
  mobileOpen: boolean;
  onMobileOpenChange: (open: boolean) => void;
  /** Optional title shown in the mobile top bar */
  mobileTitle?: string;
  /** Extra controls in the mobile top bar (e.g. notification bell) */
  mobileActions?: ReactNode;
  /** Main content test id */
  mainTestId?: string;
  /** Accent for hamburger focus ring (default pink) */
  accentClassName?: string;
}

/**
 * Desktop: persistent left sidebar.
 * Mobile: hamburger top bar + slide-over drawer with backdrop.
 */
export default function DashboardShell({
  header,
  sidebar,
  children,
  mobileOpen,
  onMobileOpenChange,
  mobileTitle = 'BeautyClinic',
  mobileActions,
  mainTestId,
  accentClassName = 'text-pink-600',
}: DashboardShellProps) {
  const titleId = useId();

  useEffect(() => {
    if (!mobileOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onMobileOpenChange(false);
    };
    document.addEventListener('keydown', onKey);
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = prev;
    };
  }, [mobileOpen, onMobileOpenChange]);

  const asideInner = (
    <>
      <div className="p-6 border-b border-gray-200 flex-shrink-0">{header}</div>
      <div className="flex-1 flex flex-col min-h-0 overflow-hidden">{sidebar}</div>
    </>
  );

  return (
    <div className="min-h-screen flex flex-col md:flex-row bg-gray-50">
      {/* Mobile top bar */}
      <div className="md:hidden sticky top-0 z-30 flex items-center gap-3 px-4 py-3 bg-white border-b border-gray-200">
        <button
          type="button"
          aria-label={mobileOpen ? 'Close menu' : 'Open menu'}
          aria-expanded={mobileOpen}
          aria-controls="app-mobile-sidebar"
          onClick={() => onMobileOpenChange(!mobileOpen)}
          className={`p-2 -ml-1 rounded-lg hover:bg-gray-100 transition-colors ${accentClassName}`}
        >
          {mobileOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
        </button>
        <span id={titleId} className="flex-1 text-base font-medium text-gray-900 truncate">
          {mobileTitle}
        </span>
        {mobileActions}
      </div>

      {/* Desktop sidebar */}
      <aside className="hidden md:flex bg-white border-r border-gray-200 w-64 flex-shrink-0 flex-col min-h-0 md:sticky md:top-0 md:h-screen">
        {asideInner}
      </aside>

      {/* Mobile drawer + backdrop */}
      <div
        className={`md:hidden fixed inset-0 z-40 ${
          mobileOpen ? 'pointer-events-auto' : 'pointer-events-none'
        }`}
        aria-hidden={!mobileOpen}
      >
        <button
          type="button"
          aria-label="Close menu"
          className={`absolute inset-0 bg-black/40 transition-opacity duration-200 ${
            mobileOpen ? 'opacity-100' : 'opacity-0'
          }`}
          onClick={() => onMobileOpenChange(false)}
        />
        <aside
          id="app-mobile-sidebar"
          role="dialog"
          aria-modal="true"
          aria-labelledby={titleId}
          className={`absolute inset-y-0 left-0 w-[min(18rem,85vw)] max-w-full bg-white shadow-xl flex flex-col min-h-0 transform transition-transform duration-200 ease-out ${
            mobileOpen ? 'translate-x-0' : '-translate-x-full'
          }`}
        >
          <div className="flex items-center justify-between px-4 py-3 border-b border-gray-200 flex-shrink-0">
            <span className="text-sm font-medium text-gray-900">Menu</span>
            <button
              type="button"
              aria-label="Close menu"
              onClick={() => onMobileOpenChange(false)}
              className="p-2 rounded-lg hover:bg-gray-100 text-gray-600"
            >
              <X className="w-5 h-5" />
            </button>
          </div>
          {asideInner}
        </aside>
      </div>

      <main className="flex-1 p-4 md:p-8 relative min-w-0" data-testid={mainTestId}>
        {children}
      </main>
    </div>
  );
}
