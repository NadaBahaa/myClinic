import { useEffect, useState } from 'react';
import { CheckCircle2, FolderOpen, Stethoscope } from 'lucide-react';
import { toast } from 'sonner';
import { apiFetch, unwrapLaravelData } from '../../lib/api';
import { useClinicConfig } from '../../lib/i18n/LocaleContext';
import { staffNotificationService } from '../../lib/services/staffNotificationService';
import PatientFileView from './PatientFileView';

type PendingSession = {
  id: string;
  patientFileId?: string;
  patientId?: string;
  patientName?: string;
  doctorId?: string;
  doctorName?: string;
  serviceName: string;
  date: string;
  paymentAmount?: number | null;
  paymentMethod?: string | null;
  clinicalNotes?: string | null;
};

export default function ConfirmSessionsView() {
  const { t, currency } = useClinicConfig();
  const [sessions, setSessions] = useState<PendingSession[]>([]);
  const [loading, setLoading] = useState(true);
  const [openFile, setOpenFile] = useState<{
    patientId: string;
    patientName: string;
    doctorId: string;
    doctorName: string;
    sessionId: string;
  } | null>(null);

  const load = () => {
    setLoading(true);
    apiFetch<unknown>('/sessions/pending-clinical')
      .then((raw) => {
        const list = unwrapLaravelData<PendingSession[]>(raw);
        setSessions(Array.isArray(list) ? list : []);
      })
      .catch(() => toast.error('Failed to load sessions'))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    load();
    staffNotificationService.list().then((items) => {
      items.filter((n) => !n.readAt && n.type === 'session_awaiting_clinical').forEach((n) => {
        void staffNotificationService.markRead(n.id);
      });
    }).catch(() => {});
  }, []);

  const confirm = async (session: PendingSession) => {
    if (!session.patientFileId) return;
    try {
      await apiFetch(`/patient-files/${session.patientFileId}/sessions/${session.id}/clinical-confirm`, {
        method: 'POST',
        body: { clinicalNotes: session.clinicalNotes || 'Confirmed in doctor portal' },
      });
      toast.success('Session confirmed');
      load();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : 'Could not confirm');
    }
  };

  if (openFile) {
    return (
      <PatientFileView
        patientId={openFile.patientId}
        patientName={openFile.patientName}
        doctorId={openFile.doctorId}
        doctorName={openFile.doctorName}
        onClose={() => {
          setOpenFile(null);
          load();
        }}
      />
    );
  }

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-2xl text-gray-900 mb-1">{t('nav.confirm-sessions')}</h1>
        <p className="text-gray-600">
          Add materials, tools, prescriptions, and before/after photos on the patient file, then confirm.
        </p>
      </div>
      {loading ? (
        <p className="text-gray-500">Loading…</p>
      ) : sessions.length === 0 ? (
        <div className="bg-white rounded-xl p-10 text-center text-gray-500">{t('confirm.empty')}</div>
      ) : (
        <div className="space-y-3">
          {sessions.map((session) => (
            <div key={session.id} className="bg-white rounded-xl shadow-sm p-5 flex flex-col md:flex-row md:items-center gap-4">
              <div className="flex-1">
                <div className="flex items-center gap-2 mb-1">
                  <Stethoscope className="w-4 h-4 text-pink-600" />
                  <h3 className="text-lg text-gray-900">{session.patientName || 'Patient'}</h3>
                </div>
                <p className="text-pink-600">{session.serviceName}</p>
                <p className="text-sm text-gray-500 mt-1">
                  {session.date}
                  {session.paymentAmount != null && ` · ${session.paymentAmount} ${currency} (${session.paymentMethod || '—'})`}
                </p>
              </div>
              <div className="flex gap-2">
                {session.patientId && session.doctorId && (
                  <button
                    type="button"
                    onClick={() =>
                      setOpenFile({
                        patientId: session.patientId!,
                        patientName: session.patientName || '',
                        doctorId: session.doctorId!,
                        doctorName: session.doctorName || '',
                        sessionId: session.id,
                      })
                    }
                    className="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
                  >
                    <FolderOpen className="w-4 h-4" />
                    {t('confirm.openFile')}
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => void confirm(session)}
                  className="flex items-center gap-2 px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700"
                >
                  <CheckCircle2 className="w-4 h-4" />
                  {t('confirm.markDone')}
                </button>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
