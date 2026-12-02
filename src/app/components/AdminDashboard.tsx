import { useState, useEffect, useCallback } from 'react';
import { Calendar, Users, UserCog, Sparkles, LogOut, Settings, Bell, Shield, Briefcase, Package, History, BarChart3, Tag } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useAuth } from '../App';
import CalendarView from './CalendarView';
import PatientsView from './PatientsView';
import DoctorsView from './DoctorsView';
import ServicesView from './ServicesView';
import SettingsView from './SettingsView';
import UsersView from './UsersView';
import StaffAlertsBell from './StaffAlertsBell';
import PractitionerTypesView from './PractitionerTypesView';
import MaterialsToolsView from './MaterialsToolsView';
import BacklogView from './BacklogView';
import AccountantDashboard from './AccountantDashboard';
import CouponsView from './CouponsView';
import AdminNotificationsView from './AdminNotificationsView';
import DashboardShell from './DashboardShell';
import { useRoleNavigation, useSyncActiveTab } from '../../lib/navigation/useRoleNavigation';
import PatientsOfDayView from './PatientsOfDayView';
import LanguageSwitcher from './LanguageSwitcher';
import { appointmentService } from '../../lib/services/appointmentService';
import { toCalendarAppointment, type Appointment } from './CalendarView';
import { formatLocalDateYYYYMMDD } from '../../lib/date';
import { useClinicConfig } from '../../lib/i18n/LocaleContext';
import { toast } from 'sonner';

type Tab = 'calendar' | 'patients-day' | 'patients' | 'doctors' | 'services' | 'coupons' | 'users' | 'settings' | 'practitioner-types' | 'materials-tools' | 'backlog' | 'reports' | 'notifications';

const TAB_ICONS: Record<Tab, LucideIcon> = {
  calendar: Calendar,
  'patients-day': Bell,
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
  const [mobileOpen, setMobileOpen] = useState(false);
  const { user, logout } = useAuth();
  const { t } = useClinicConfig();
  const { sidebarTabs, isTabVisible } = useRoleNavigation('admin');
  const [dayAppointments, setDayAppointments] = useState<Appointment[]>([]);

  const loadPatientsOfDayAppointments = useCallback(() => {
    const today = new Date();
    const todayStr = formatLocalDateYYYYMMDD(today);
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    const tomorrowStr = formatLocalDateYYYYMMDD(tomorrow);
    Promise.all([appointmentService.byDate(todayStr), appointmentService.byDate(tomorrowStr)])
      .then(([a, b]) => setDayAppointments([...a.map(toCalendarAppointment), ...b.map(toCalendarAppointment)]))
      .catch(() => toast.error('Failed to load appointments'));
  }, []);

  useEffect(() => {
    if (activeTab === 'patients-day') {
      loadPatientsOfDayAppointments();
    }
  }, [activeTab, loadPatientsOfDayAppointments]);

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
        <div className="scale-90">
          <StaffAlertsBell />
        </div>
      }
      header={
        <>
          <div className="flex items-center gap-2 mb-2">
            <Sparkles className="w-6 h-6 text-pink-600" />
            <span className="text-lg text-gray-900">BeautyClinic</span>
          </div>
          <p className="text-sm text-gray-600">{user.name}</p>
          <p className="text-xs text-gray-500">{user.email}</p>
          <LanguageSwitcher />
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
                    <span className="text-left truncate">{t(`nav.${tab.id}`, tab.label)}</span>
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
      <div className="hidden md:block fixed top-8 right-8 z-40">
        <StaffAlertsBell />
      </div>

      {sidebarTabs.length === 0 && (
        <p className="text-gray-500">No modules are enabled for your account. Contact a super admin.</p>
      )}

      {activeTab === 'calendar' && isTabVisible('calendar') && <CalendarView />}
      {activeTab === 'patients-day' && isTabVisible('patients-day') && (
        <PatientsOfDayView
          appointments={dayAppointments}
          userRole="admin"
          currentUserId={user.id}
          onAppointmentsChange={loadPatientsOfDayAppointments}
        />
      )}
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
    </DashboardShell>
  );
}
