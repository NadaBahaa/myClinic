import { useState, useEffect, useCallback } from "react";
import {
  Calendar,
  ChevronLeft,
  ChevronRight,
  LogOut,
  Users,
  Clock,
  Bell,
  FolderOpen,
  Package,
  Menu,
  X,
} from "lucide-react";
import { useAuth } from "../App";
import type { Appointment } from "./CalendarView";
import DailyCalendar from "./DailyCalendar";
import MonthlyCalendar from "./MonthlyCalendar";
import PatientsOfDayView from "./PatientsOfDayView";
import PatientsView from "./PatientsView";
import MaterialsToolsView from "./MaterialsToolsView";
import { appointmentService } from "../../lib/services/appointmentService";
import { toast } from "sonner";
import { formatLocalDateYYYYMMDD } from "../../lib/date";
import { useRoleNavigation, useSyncActiveTab } from "../../lib/navigation/useRoleNavigation";

function toTimeHHMM(t: string): string {
  if (!t) return "";
  const parts = String(t).trim().split(":");
  return parts.length >= 2 ? `${parts[0].padStart(2, "0")}:${parts[1].padStart(2, "0")}` : t;
}

function toCalendarAppointment(api: {
  id: string;
  patientId: string;
  patientName: string;
  doctorId: string;
  doctorName: string;
  services?: string[];
  date: string;
  startTime: string;
  endTime: string;
  duration: number;
  status: string;
  notes?: string;
}): Appointment {
  return {
    id: api.id,
    patientId: api.patientId,
    patientName: api.patientName,
    doctorId: api.doctorId,
    doctorName: api.doctorName,
    serviceId: "",
    serviceName: (api.services || []).join(", ") || "—",
    date: new Date(api.date),
    startTime: toTimeHHMM(api.startTime),
    endTime: toTimeHHMM(api.endTime),
    duration: api.duration,
    status: api.status as Appointment["status"],
    notes: api.notes,
  };
}

export default function DoctorPortal() {
  const { user, logout } = useAuth();
  const { sidebarTabs, isTabVisible } = useRoleNavigation('doctor');
  const [activeTab, setActiveTab] = useState<"calendar" | "patients-day" | "my-patients" | "materials-tools">("calendar");
  const [mobileOpen, setMobileOpen] = useState(false);
  const [view, setView] = useState<"daily" | "monthly">("daily");
  const [currentDate, setCurrentDate] = useState(new Date());
  const [appointments, setAppointments] = useState<Appointment[]>([]);
  const [loading, setLoading] = useState(true);

  const doctorUuid = user?.doctorId ?? null;

  const fetchAppointments = useCallback(() => {
    if (!doctorUuid) {
      setAppointments([]);
      setLoading(false);
      return;
    }
    setLoading(true);
    // Patients of the Day needs today + tomorrow; calendar uses daily/monthly range
    if (activeTab === "patients-day") {
      const today = new Date();
      const todayStr = formatLocalDateYYYYMMDD(today);
      const tomorrow = new Date(today);
      tomorrow.setDate(tomorrow.getDate() + 1);
      const tomorrowStr = formatLocalDateYYYYMMDD(tomorrow);
      Promise.all([
        appointmentService.byDate(todayStr),
        appointmentService.byDate(tomorrowStr),
      ])
        .then(([a, b]) =>
          setAppointments([...a.map(toCalendarAppointment), ...b.map(toCalendarAppointment)]),
        )
        .catch(() => toast.error("Failed to load appointments"))
        .finally(() => setLoading(false));
      return;
    }
    if (view === "daily") {
      const dateStr = formatLocalDateYYYYMMDD(currentDate);
      appointmentService
        .byDate(dateStr)
        .then((list) => setAppointments(list.map(toCalendarAppointment)))
        .catch(() => toast.error("Failed to load appointments"))
        .finally(() => setLoading(false));
    } else {
      const year = currentDate.getFullYear();
      const month = currentDate.getMonth();
      const dateFrom = `${year}-${String(month + 1).padStart(2, "0")}-01`;
      const lastDay = new Date(year, month + 1, 0).getDate();
      const dateTo = `${year}-${String(month + 1).padStart(2, "0")}-${String(lastDay).padStart(2, "0")}`;
      appointmentService
        .byDateRange(dateFrom, dateTo)
        .then((list) => setAppointments(list.map(toCalendarAppointment)))
        .catch(() => toast.error("Failed to load appointments"))
        .finally(() => setLoading(false));
    }
  }, [currentDate, view, doctorUuid, activeTab]);

  useEffect(() => {
    fetchAppointments();
  }, [fetchAppointments]);

  useSyncActiveTab(activeTab, setActiveTab, sidebarTabs);

  if (!user) return null;

  const showCalendarModule = isTabVisible('calendar');

  const showDailyView = showCalendarModule;

  const showMonthlyView = showCalendarModule;

  const handlePrevious = () => {
    const newDate = new Date(currentDate);
    if (view === "daily") {
      newDate.setDate(newDate.getDate() - 1);
    } else {
      newDate.setMonth(newDate.getMonth() - 1);
    }
    setCurrentDate(newDate);
  };

  const handleNext = () => {
    const newDate = new Date(currentDate);
    if (view === "daily") {
      newDate.setDate(newDate.getDate() + 1);
    } else {
      newDate.setMonth(newDate.getMonth() + 1);
    }
    setCurrentDate(newDate);
  };

  const handleToday = () => {
    setCurrentDate(new Date());
  };

  const formatDate = () => {
    if (view === "daily") {
      return currentDate.toLocaleDateString("en-US", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric",
      });
    }
    return currentDate.toLocaleDateString("en-US", {
      year: "numeric",
      month: "long",
    });
  };

  const todayAppointments = appointments.filter((apt) => {
    const aptDate = new Date(apt.date);
    const today = new Date();
    return (
      aptDate.getDate() === today.getDate() &&
      aptDate.getMonth() === today.getMonth() &&
      aptDate.getFullYear() === today.getFullYear()
    );
  });

  const currentViewAppointments = appointments.filter((apt) => {
    const aptDate = new Date(apt.date);
    if (view === "daily") {
      return (
        aptDate.getDate() === currentDate.getDate() &&
        aptDate.getMonth() === currentDate.getMonth() &&
        aptDate.getFullYear() === currentDate.getFullYear()
      );
    } else {
      return (
        aptDate.getMonth() === currentDate.getMonth() &&
        aptDate.getFullYear() === currentDate.getFullYear()
      );
    }
  });

  const handleStatusChange = (
    appointmentId: string,
    newStatus: Appointment["status"],
  ) => {
    setAppointments((prev) =>
      prev.map((apt) =>
        apt.id === appointmentId
          ? { ...apt, status: newStatus }
          : apt,
      ),
    );
  };

  return (
    <div className="min-h-screen flex flex-col" data-testid="doctor-portal">
      {/* Mobile top bar — above drawer overlay so controls stay tappable */}
      <div className="md:hidden sticky top-0 z-50 flex items-center gap-3 px-4 py-3 bg-white border-b border-gray-200">
        <button
          type="button"
          aria-label={mobileOpen ? "Close menu" : "Open menu"}
          onClick={() => setMobileOpen((o) => !o)}
          className="p-2 -ml-1 rounded-lg hover:bg-gray-100 text-pink-600"
        >
          {mobileOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
        </button>
        <div className="flex-1 min-w-0">
          <p className="text-base font-medium text-gray-900 truncate">Doctor Portal</p>
          <p className="text-xs text-gray-600 truncate">{user?.name}</p>
        </div>
        <button
          type="button"
          onClick={logout}
          className="p-2 rounded-lg text-gray-700 hover:bg-gray-100"
          aria-label="Logout"
        >
          <LogOut className="w-5 h-5" />
        </button>
      </div>

      {/* Desktop header */}
      <header className="hidden md:block bg-white border-b border-gray-200 px-4 md:px-8 py-4">
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-xl text-gray-900">
              Doctor Portal
            </h1>
            <p className="text-sm text-gray-600">
              {user?.name}
            </p>
          </div>
          <button
            onClick={logout}
            className="flex items-center gap-2 px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
          >
            <LogOut className="w-5 h-5" />
            <span>Logout</span>
          </button>
        </div>
      </header>

      {/* Mobile drawer (starts below top bar) */}
      <div
        className={`md:hidden fixed inset-x-0 bottom-0 top-16 z-40 ${mobileOpen ? "pointer-events-auto" : "pointer-events-none"}`}
        aria-hidden={!mobileOpen}
      >
        <button
          type="button"
          aria-label="Close menu"
          className={`absolute inset-0 bg-black/40 transition-opacity duration-200 ${mobileOpen ? "opacity-100" : "opacity-0"}`}
          onClick={() => setMobileOpen(false)}
        />
        <aside
          className={`absolute inset-y-0 left-0 w-[min(18rem,85vw)] bg-white shadow-xl flex flex-col transform transition-transform duration-200 ease-out ${
            mobileOpen ? "translate-x-0" : "-translate-x-full"
          }`}
        >
          <div className="flex items-center justify-between px-4 py-3 border-b border-gray-200">
            <span className="text-sm font-medium text-gray-900">Menu</span>
            <button type="button" aria-label="Close menu" onClick={() => setMobileOpen(false)} className="p-2 rounded-lg hover:bg-gray-100">
              <X className="w-5 h-5" />
            </button>
          </div>
          <nav className="p-4 space-y-1 flex-1 overflow-y-auto">
            {sidebarTabs.map((tab) => {
              const icons: Record<string, typeof Calendar> = {
                calendar: Calendar,
                "patients-day": Bell,
                "my-patients": FolderOpen,
                "materials-tools": Package,
              };
              const Icon = icons[tab.id] ?? Calendar;
              return (
                <button
                  key={tab.id}
                  type="button"
                  onClick={() => {
                    setActiveTab(tab.id as typeof activeTab);
                    setMobileOpen(false);
                  }}
                  className={`w-full flex items-center gap-3 px-4 py-3 rounded-lg transition-colors ${
                    activeTab === tab.id
                      ? "bg-pink-50 text-pink-700"
                      : "text-gray-700 hover:bg-gray-50"
                  }`}
                >
                  <Icon className="w-5 h-5" />
                  {tab.label}
                </button>
              );
            })}
          </nav>
          <div className="p-4 border-t border-gray-200">
            <button
              type="button"
              onClick={logout}
              className="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-50"
            >
              <LogOut className="w-5 h-5" />
              Logout
            </button>
          </div>
        </aside>
      </div>

      <div className="flex-1 p-4 md:p-8">
        {/* Desktop Navigation Tabs */}
        <div className="mb-6 border-b border-gray-200 hidden md:block">
          <div className="flex flex-wrap gap-2">
            {sidebarTabs.map((tab) => {
              const icons: Record<string, typeof Calendar> = {
                calendar: Calendar,
                'patients-day': Bell,
                'my-patients': FolderOpen,
                'materials-tools': Package,
              };
              const Icon = icons[tab.id] ?? Calendar;
              return (
                <button
                  key={tab.id}
                  onClick={() => setActiveTab(tab.id as typeof activeTab)}
                  className={`flex items-center gap-2 px-4 py-2 border-b-2 transition-colors ${
                    activeTab === tab.id
                      ? "border-pink-600 text-pink-600"
                      : "border-transparent text-gray-600 hover:text-gray-900"
                  }`}
                >
                  <Icon className="w-5 h-5" />
                  {tab.label}
                </button>
              );
            })}
          </div>
        </div>

        {sidebarTabs.length === 0 && (
          <p className="text-gray-500">No modules are enabled for your account. Contact a super admin.</p>
        )}

        {isTabVisible('materials-tools') && activeTab === "materials-tools" && <MaterialsToolsView />}

        {/* Patients of the Day Tab */}
        {isTabVisible('patients-day') && activeTab === "patients-day" && (
          <PatientsOfDayView
            appointments={appointments}
            userRole="doctor"
            currentUserId={user.doctorId ?? ""}
          />
        )}

        {/* My Patients Tab */}
        {isTabVisible('my-patients') && activeTab === "my-patients" && (
          <PatientsView isDoctorView={true} doctorId={user.doctorId ?? user.id} doctorName={user.name} />
        )}

        {/* Calendar Tab */}
        {isTabVisible('calendar') && activeTab === "calendar" && (
          <>
            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
              <div className="bg-white p-6 rounded-xl shadow-sm">
                <div className="flex items-center gap-3 mb-2">
                  <div className="p-2 bg-pink-100 rounded-lg">
                    <Calendar className="w-5 h-5 text-pink-600" />
                  </div>
                  <span className="text-gray-600">
                    Today's Appointments
                  </span>
                </div>
                <p className="text-3xl text-gray-900">
                  {todayAppointments.length}
                </p>
              </div>

              <div className="bg-white p-6 rounded-xl shadow-sm">
                <div className="flex items-center gap-3 mb-2">
                  <div className="p-2 bg-blue-100 rounded-lg">
                    <Users className="w-5 h-5 text-blue-600" />
                  </div>
                  <span className="text-gray-600">
                    Total Patients
                  </span>
                </div>
                <p className="text-3xl text-gray-900">
                  {
                    new Set(appointments.map((a) => a.patientId))
                      .size
                  }
                </p>
              </div>

              <div className="bg-white p-6 rounded-xl shadow-sm">
                <div className="flex items-center gap-3 mb-2">
                  <div className="p-2 bg-purple-100 rounded-lg">
                    <Clock className="w-5 h-5 text-purple-600" />
                  </div>
                  <span className="text-gray-600">
                    Next Appointment
                  </span>
                </div>
                <p className="text-lg text-gray-900">
                  {todayAppointments.length > 0
                    ? todayAppointments[0].startTime
                    : "None"}
                </p>
              </div>
            </div>

            {/* Calendar Header */}
            <div className="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
              <div>
                <h2 className="text-2xl text-gray-900 mb-2">
                  My Schedule
                </h2>
                <div className="flex items-center gap-2">
                  <button
                    onClick={handlePrevious}
                    className="p-2 hover:bg-gray-100 rounded-lg transition-colors"
                  >
                    <ChevronLeft className="w-5 h-5" />
                  </button>
                  <span className="text-lg text-gray-700 min-w-[200px] text-center">
                    {formatDate()}
                  </span>
                  <button
                    onClick={handleNext}
                    className="p-2 hover:bg-gray-100 rounded-lg transition-colors"
                  >
                    <ChevronRight className="w-5 h-5" />
                  </button>
                  <button
                    onClick={handleToday}
                    className="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors ml-2"
                  >
                    Today
                  </button>
                </div>
              </div>

              <div className="flex bg-gray-100 rounded-lg p-1">
                <button
                  onClick={() => setView("daily")}
                  className={`px-4 py-2 rounded-lg transition-colors ${
                    view === "daily"
                      ? "bg-white shadow-sm"
                      : "text-gray-600"
                  }`}
                >
                  Daily
                </button>
                <button
                  onClick={() => setView("monthly")}
                  className={`px-4 py-2 rounded-lg transition-colors ${
                    view === "monthly"
                      ? "bg-white shadow-sm"
                      : "text-gray-600"
                  }`}
                >
                  Monthly
                </button>
              </div>
            </div>

            {/* Calendar View */}
            {view === "daily" && showDailyView && (
              <div className="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div className="p-4 border-b border-gray-200">
                  <h3 className="text-lg text-gray-900">
                    Daily Schedule
                  </h3>
                </div>
                <DailyCalendar
                  date={currentDate}
                  appointments={appointments}
                  onAppointmentUpdate={(apt) =>
                    setAppointments((prev) =>
                      prev.map((a) => (a.id === apt.id ? apt : a)),
                    )
                  }
                  onAppointmentDelete={(id) =>
                    setAppointments((prev) =>
                      prev.filter((a) => a.id !== id),
                    )
                  }
                  onAppointmentEdit={() => {}}
                />
              </div>
            )}

            {view === "monthly" && showMonthlyView && (
              <div className="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div className="p-4 border-b border-gray-200">
                  <h3 className="text-lg text-gray-900">
                    Monthly Overview
                  </h3>
                </div>
                <MonthlyCalendar
                  date={currentDate}
                  appointments={appointments}
                  onDateSelect={(date) => {
                    setCurrentDate(date);
                    if (showDailyView) {
                      setView("daily");
                    }
                  }}
                />
              </div>
            )}

            {/* Appointments List */}
            <div className="bg-white rounded-xl shadow-sm p-6">
              <h3 className="text-lg text-gray-900 mb-4">
                {view === "daily"
                  ? "Today's Appointments"
                  : "This Month's Appointments"}
              </h3>

              {currentViewAppointments.length === 0 ? (
                <div className="text-center py-12 text-gray-600">
                  No appointments scheduled for this{" "}
                  {view === "daily" ? "day" : "month"}.
                </div>
              ) : (
                <div className="space-y-4">
                  {currentViewAppointments
                    .sort(
                      (a, b) =>
                        new Date(a.date).getTime() -
                          new Date(b.date).getTime() ||
                        a.startTime.localeCompare(b.startTime),
                    )
                    .map((apt) => (
                      <div
                        key={apt.id}
                        className="border border-gray-200 rounded-lg p-4 hover:border-pink-300 transition-colors"
                      >
                        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                          <div className="flex-1">
                            <div className="flex items-start justify-between mb-2">
                              <div>
                                <h4 className="text-lg text-gray-900">
                                  {apt.patientName}
                                </h4>
                                <p className="text-pink-600">
                                  {apt.serviceName}
                                </p>
                              </div>
                              <span
                                className={`px-3 py-1 rounded-full text-sm ${
                                  apt.status === "scheduled"
                                    ? "bg-blue-100 text-blue-700"
                                    : apt.status === "completed"
                                      ? "bg-green-100 text-green-700"
                                      : "bg-gray-100 text-gray-700"
                                }`}
                              >
                                {apt.status
                                  .charAt(0)
                                  .toUpperCase() +
                                  apt.status.slice(1)}
                              </span>
                            </div>
                            <div className="flex flex-wrap gap-4 text-sm text-gray-600">
                              <div className="flex items-center gap-1">
                                <Calendar className="w-4 h-4" />
                                {new Date(
                                  apt.date,
                                ).toLocaleDateString()}
                              </div>
                              <div className="flex items-center gap-1">
                                <Clock className="w-4 h-4" />
                                {apt.startTime} - {apt.endTime} (
                                {apt.duration} min)
                              </div>
                            </div>
                            {apt.notes && (
                              <p className="mt-2 text-sm text-gray-600 bg-gray-50 p-2 rounded">
                                Note: {apt.notes}
                              </p>
                            )}
                          </div>
                          <div className="flex gap-2 flex-shrink-0">
                            {apt.status === "scheduled" && (
                              <>
                                <button
                                  onClick={() =>
                                    handleStatusChange(
                                      apt.id,
                                      "completed",
                                    )
                                  }
                                  className="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm"
                                >
                                  Complete
                                </button>
                                <button
                                  onClick={() =>
                                    handleStatusChange(
                                      apt.id,
                                      "cancelled",
                                    )
                                  }
                                  className="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors text-sm"
                                >
                                  Cancel
                                </button>
                              </>
                            )}
                          </div>
                        </div>
                      </div>
                    ))}
                </div>
              )}
            </div>
          </>
        )}
      </div>
    </div>
  );
}