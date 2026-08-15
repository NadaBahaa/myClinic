import { useState } from 'react';
import { Calendar, Users, UserCog, Sparkles, LogOut, Settings, Bell, Shield, Briefcase, Package, History, BarChart3, Tag } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useAuth } from '../App';
import CalendarView from './CalendarView';
import PatientsView from './PatientsView';
import DoctorsView from './DoctorsView';
import ServicesView from './ServicesView';
import SettingsView from './SettingsView';
import UsersView from './UsersView';
import NotificationPanel from './NotificationPanel';
import PractitionerTypesView from './PractitionerTypesView';
import MaterialsToolsView from './MaterialsToolsView';
import BacklogView from './BacklogView';
import AccountantDashboard from './AccountantDashboard';
import CouponsView from './CouponsView';
import AdminNotificationsView from './AdminNotificationsView';
import DashboardShell from './DashboardShell';
import { useRoleNavigation, useSyncActiveTab } from '../../lib/navigation/useRoleNavigation';

type Tab = 'calendar' | 'patients' | 'doctors' | 'services' | 'coupons' | 'users' | 'settings' | 'practitioner-types' | 'materials-tools' | 'backlog' | 'reports' | 'notifications';

const TAB_ICONS: Record<Tab, LucideIcon> = {
  calendar: Calendar,
  patients: Users,
  doctors: UserCog,
  services: Sparkles,
  coupons: Tag,
  users: Shield,
  settings: Settings,
  'practitioner-types': Briefcase,
  'materials-tools': Package,
  backlog: History,
  reports: BarChart3,
  notifications: Bell,
};

export default function AdminDashboard() {
  const [activeTab, setActiveTab] = useState<Tab>('calendar');
  const [showNotifications, setShowNotifications] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const { user, logout } = useAuth();
  const { sidebarTabs, isTabVisible } = useRoleNavigation('admin');

  useSyncActiveTab(activeTab, setActiveTab, sidebarTabs);

  if (!user) return null;

  const selectTab = (id: Tab) => {
    setActiveTab(id);
    setMobileOpen(false);
  };

  return (
    <DashboardShell
      mobileOpen={mobileOpen}
      onMobileOpenChange={setMobileOpen}
      mobileTitle="Admin"
      mainTestId="admin-dashboard"
      mobileActions={
        <button
          type="button"
          onClick={() => setShowNotifications(!showNotifications)}
          className="relative p-2 rounded-full border border-gray-200 bg-white shadow-sm"
          aria-label="Notifications"
        >
          <Bell className="w-5 h-5 text-gray-700" />
          <span className="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-red-500 rounded-full" />
        </button>
      }
      header={
        <>
          <div className="flex items-center gap-2 mb-2">
            <Sparkles className="w-6 h-6 text-pink-600" />
            <span className="text-lg text-gray-900">BeautyClinic</span>
          </div>
          <p className="text-sm text-gray-600">{user.name}</p>
          <p className="text-xs text-gray-500">{user.email}</p>
          <div className="mt-2">
            <span className="inline-block px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded-full">
              Admin
            </span>
          </div>
        </>
      }
      sidebar={
        <>
          <nav className="flex-1 overflow-y-auto min-h-0 p-4">
            <div className="space-y-1">
              {sidebarTabs.map((tab) => {
                const Icon = TAB_ICONS[tab.id as Tab] ?? Sparkles;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => selectTab(tab.id as Tab)}
                    className={`w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors ${
                      activeTab === tab.id
                        ? 'bg-pink-50 text-pink-700'
                        : 'text-gray-700 hover:bg-gray-50'
                    }`}
                  >
                    <Icon className="w-5 h-5 flex-shrink-0" />
                    <span className="text-left truncate">{tab.label}</span>
                  </button>
                );
              })}
            </div>
          </nav>
          <div className="p-4 flex-shrink-0 border-t border-gray-200">
            <button
              type="button"
              onClick={logout}
              className="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors"
            >
              <LogOut className="w-5 h-5" />
              <span>Logout</span>
            </button>
          </div>
        </>
      }
    >
      <h1 className="hidden md:block text-2xl font-semibold text-gray-900 mb-4">Admin Dashboard</h1>
      <button
        type="button"
        onClick={() => setShowNotifications(!showNotifications)}
        className="hidden md:block fixed top-8 right-8 p-3 bg-white rounded-full shadow-lg hover:shadow-xl transition-shadow z-40 border border-gray-200"
        aria-label="Notifications"
      >
        <Bell className="w-5 h-5 text-gray-700" />
        <span className="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full" />
      </button>

      {sidebarTabs.length === 0 && (
        <p className="text-gray-500">No modules are enabled for your account. Contact a super admin.</p>
      )}

      {activeTab === 'calendar' && isTabVisible('calendar') && <CalendarView />}
      {activeTab === 'patients' && isTabVisible('patients') && <PatientsView />}
      {activeTab === 'doctors' && isTabVisible('doctors') && <DoctorsView />}
      {activeTab === 'services' && isTabVisible('services') && <ServicesView />}
      {activeTab === 'coupons' && isTabVisible('coupons') && <CouponsView />}
      {activeTab === 'materials-tools' && isTabVisible('materials-tools') && <MaterialsToolsView />}
      {activeTab === 'practitioner-types' && isTabVisible('practitioner-types') && <PractitionerTypesView />}
      {activeTab === 'users' && isTabVisible('users') && <UsersView />}
      {activeTab === 'backlog' && isTabVisible('backlog') && <BacklogView />}
      {activeTab === 'reports' && isTabVisible('reports') && <AccountantDashboard embedded />}
      {activeTab === 'notifications' && isTabVisible('notifications') && (
        <div className="p-0 md:p-6">
          <h2 className="text-xl font-semibold text-gray-900 mb-2">Patient Notifications</h2>
          <p className="text-sm text-gray-500 mb-6">
            View per-patient notification counts, sent messages, and send reminders to upcoming appointments.
          </p>
          <AdminNotificationsView />
        </div>
      )}
      {activeTab === 'settings' && isTabVisible('settings') && <SettingsView />}

      {showNotifications && <NotificationPanel onClose={() => setShowNotifications(false)} />}
    </DashboardShell>
  );
}
