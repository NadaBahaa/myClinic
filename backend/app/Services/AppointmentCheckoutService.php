<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\PatientFile;
use App\Models\Service;
use App\Models\SessionRecord;
use App\Models\StaffNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentCheckoutService
{
    public function __construct(private readonly SessionRecordService $sessions)
    {
    }

    public function hasSessionStarted(Appointment $appointment): bool
    {
        $start = Carbon::parse(
            $appointment->date->toDateString().' '.$this->normalizeTime($appointment->start_time),
            config('app.timezone')
        );

        return now(config('app.timezone'))->greaterThanOrEqualTo($start);
    }

    public function isPaid(Appointment $appointment): bool
    {
        return $appointment->relationLoaded('sessionRecord')
            ? $appointment->sessionRecord !== null
            : $appointment->sessionRecord()->exists();
    }

    /**
     * Record payment by creating a session record and marking the appointment completed.
     */
    public function checkout(
        Appointment $appointment,
        User $actor,
        float $paymentAmount,
        string $paymentMethod
    ): SessionRecord {
        $appointment->loadMissing(['patient', 'doctor.user', 'services', 'sessionRecord']);

        if ($appointment->status === 'cancelled') {
            abort(422, 'Cannot complete a cancelled appointment.');
        }

        if ($this->isPaid($appointment)) {
            abort(422, 'This appointment has already been completed.');
        }

        if (! $this->hasSessionStarted($appointment)) {
            abort(422, 'Completion is available once the session start time has passed.');
        }

        $service = $appointment->services->first();
        if (! $service) {
            abort(422, 'Appointment has no linked service to bill.');
        }

        $method = strtolower($paymentMethod);
        if (! in_array($method, ['cash', 'visa'], true)) {
            abort(422, 'Payment method must be cash or visa.');
        }

        return DB::transaction(function () use ($appointment, $service, $actor, $paymentAmount, $method) {
            $file = PatientFile::getOrCreate($appointment->patient_id, $appointment->doctor_id);

            $session = $this->sessions->createFromCheckout(
                $file,
                $appointment,
                $service,
                $actor->name,
                $paymentAmount,
                $method,
                $actor->id
            );

            if ($appointment->status !== 'completed') {
                $appointment->update(['status' => 'completed']);
                $appointment->patient->increment('total_visits');
                $appointment->patient->update(['last_visit' => $appointment->date]);
            }

            $this->notifyDoctor($appointment, $session, $actor, $file);

            ActivityLog::log(
                $actor->id,
                'checkout',
                'appointment',
                $appointment->uuid,
                null,
                [
                    'sessionUuid'    => $session->uuid,
                    'paymentAmount'  => $session->payment_amount,
                    'paymentMethod'  => $session->payment_method,
                ]
            );

            return $session->load(['materialUsages.material', 'service', 'coupon', 'patientFile.patient', 'patientFile.doctor']);
        });
    }

    private function notifyDoctor(Appointment $appointment, SessionRecord $session, User $actor, PatientFile $file): void
    {
        $doctorUserId = $appointment->doctor?->user_id;
        if (! $doctorUserId || (int) $doctorUserId === (int) $actor->id) {
            return;
        }

        StaffNotification::create([
            'user_id' => $doctorUserId,
            'type'    => 'session_awaiting_clinical',
            'title'   => 'Session awaiting your confirmation',
            'body'    => $appointment->patient?->name.' — '.$session->service_name.'. Add materials, tools, prescription, or photos.',
            'data'    => [
                'sessionId'     => $session->uuid,
                'patientFileId' => $file->uuid,
                'patientId'     => $appointment->patient?->uuid,
                'patientName'   => $appointment->patient?->name,
                'doctorId'      => $appointment->doctor?->uuid,
                'doctorName'    => $appointment->doctor?->name,
                'appointmentId' => $appointment->uuid,
            ],
        ]);
    }

    private function normalizeTime(string $time): string
    {
        $parts = explode(':', trim($time));

        return sprintf('%02d:%02d:00', (int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0));
    }
}
