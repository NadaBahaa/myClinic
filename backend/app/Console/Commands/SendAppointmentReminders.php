<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\NotificationRecord;
use App\Models\Setting;
use App\Services\SmsMisrService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send appointment reminders by SMS for appointments the same day, or 1–2 days ahead.';

    public function __construct(private readonly SmsMisrService $smsMisr)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        [$dateFrom, $dateTo] = Setting::reminderDateRange();

        $appointments = Appointment::with(['patient', 'doctor', 'services'])
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->where('status', 'scheduled')
            ->whereDoesntHave('notifications', fn ($q) => $q->where('type', 'reminder')->where('status', 'sent'))
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($appointments as $appointment) {
            $patient = $appointment->patient;
            $doctor  = $appointment->doctor;
            $time = substr((string) $appointment->start_time, 0, 5);
            $clinicName = Setting::get('clinic_name', 'Derma Cure Clinic');
            $smsBody = "Hi {$patient->name}, your appointment at {$clinicName} is on {$appointment->date->toDateString()} at {$time} with {$doctor->name}.";

            $smsStatus = 'sent';
            try {
                if (empty($patient->phone)) {
                    $smsStatus = 'failed';
                    Log::error('Reminder SMS skipped: patient has no phone', ['patient' => $patient->id]);
                } elseif (! $this->smsMisr->isConfigured()) {
                    $smsStatus = 'failed';
                    Log::error('SMSMisr is not configured; SMS reminder skipped', [
                        'patient' => $patient->id,
                        'reason'  => $this->smsMisr->configurationError(),
                    ]);
                } else {
                    $result = $this->smsMisr->send($smsBody, $patient->phone);
                    if (! $result['ok']) {
                        $smsStatus = 'failed';
                        Log::error('SMSMisr returned failure', [
                            'patient' => $patient->id,
                            'code'    => $result['code'],
                            'message' => $result['message'],
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                $smsStatus = 'failed';
                Log::error('Reminder SMS send failed', ['patient' => $patient->id, 'error' => $e->getMessage()]);
            }

            NotificationRecord::create([
                'patient_id'     => $patient->id,
                'appointment_id' => $appointment->id,
                'type'           => 'reminder',
                'sent_at'        => now(),
                'sent_by'        => 'Scheduled job',
                'method'         => 'sms',
                'status'         => $smsStatus,
                'message'        => $smsBody,
            ]);
            if ($smsStatus === 'sent') {
                $sent++;
            } else {
                $failed++;
            }
        }

        $this->info("Reminders: {$sent} sent, {$failed} failed, {$appointments->count()} total.");
        return 0;
    }
}
