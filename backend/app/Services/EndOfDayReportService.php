<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\MaterialOrTool;
use App\Models\SessionMaterialUsage;
use App\Models\SessionRecord;
use App\Models\Setting;
use Illuminate\Support\Collection;

class EndOfDayReportService
{
    /**
     * Build a structured end-of-day report for the given date (Y-m-d).
     *
     * @return array{
     *   date: string,
     *   clinic: string,
     *   currency: string,
     *   summary: array<string, int|float>,
     *   patients: list<array<string, mixed>>,
     *   materialsUsed: list<array<string, mixed>>,
     *   stockSnapshot: list<array<string, mixed>>
     * }
     */
    public function build(string $date): array
    {
        $sessions = SessionRecord::with([
            'patientFile.patient',
            'patientFile.doctor',
            'materialUsages.material',
        ])
            ->whereDate('date', $date)
            ->orderBy('created_at')
            ->get();

        $appointments = Appointment::with(['patient', 'doctor'])
            ->whereDate('date', $date)
            ->get();

        $patients = $this->buildPatientRows($sessions);
        $materialsUsed = $this->buildMaterialsUsed($sessions, $date);
        $stockSnapshot = $this->buildStockSnapshot($materialsUsed);

        $paymentTotal = (float) $sessions->sum(fn (SessionRecord $s) => $this->paymentAmount($s));
        $cash = (float) $sessions->where('payment_method', 'cash')->sum(fn (SessionRecord $s) => $this->paymentAmount($s));
        $visa = (float) $sessions->where('payment_method', 'visa')->sum(fn (SessionRecord $s) => $this->paymentAmount($s));
        $otherPayments = round($paymentTotal - $cash - $visa, 2);

        return [
            'date'     => $date,
            'clinic'   => (string) Setting::get('clinic_name', 'Derma Cure Clinic'),
            'currency' => (string) Setting::get('currency', 'EGP'),
            'summary'  => [
                'appointments_count'      => $appointments->count(),
                'unique_patients'         => $patients->count(),
                'sessions_count'          => $sessions->count(),
                'payments_total'          => round($paymentTotal, 2),
                'payments_cash'           => round($cash, 2),
                'payments_visa'           => round($visa, 2),
                'payments_other'          => $otherPayments,
                'materials_lines'         => $materialsUsed->count(),
                'materials_qty_used'      => round((float) $materialsUsed->sum('quantityUsed'), 3),
                'materials_cost'          => round((float) $materialsUsed->sum('totalCost'), 2),
                'low_stock_items'         => $stockSnapshot->where('isLowStock', true)->count(),
            ],
            'patients'       => $patients->values()->all(),
            'materialsUsed'  => $materialsUsed->values()->all(),
            'stockSnapshot'  => $stockSnapshot->values()->all(),
        ];
    }

    /**
     * Plain-text body for email (and artisan preview).
     */
    public function toPlainText(array $report): string
    {
        $currency = $report['currency'];
        $s = $report['summary'];

        $lines = [
            "{$report['clinic']} — End of day report for {$report['date']}",
            '',
            'SUMMARY',
            "Appointments today: {$s['appointments_count']}",
            "Unique patients treated: {$s['unique_patients']}",
            "Sessions: {$s['sessions_count']}",
            "Payments total: {$s['payments_total']} {$currency}",
            "  Cash: {$s['payments_cash']} {$currency}",
            "  Visa: {$s['payments_visa']} {$currency}",
            "  Other/unset: {$s['payments_other']} {$currency}",
            "Materials used (lines): {$s['materials_lines']} | qty: {$s['materials_qty_used']} | cost: {$s['materials_cost']} {$currency}",
            "Low stock items: {$s['low_stock_items']}",
            '',
            'PATIENTS & PAYMENTS',
        ];

        if ($report['patients'] === []) {
            $lines[] = 'No paid/recorded sessions today.';
        } else {
            foreach ($report['patients'] as $p) {
                $lines[] = sprintf(
                    '- %s | sessions: %d | paid: %s %s (cash %s / visa %s)',
                    $p['patientName'],
                    $p['sessionsCount'],
                    number_format((float) $p['totalPaid'], 2),
                    $currency,
                    number_format((float) $p['cashPaid'], 2),
                    number_format((float) $p['visaPaid'], 2)
                );
                foreach ($p['sessions'] as $sess) {
                    $lines[] = sprintf(
                        '    · %s — %s %s (%s) via %s',
                        $sess['serviceName'],
                        number_format((float) $sess['amount'], 2),
                        $currency,
                        $sess['paymentMethod'] ?: '—',
                        $sess['doctorName']
                    );
                }
            }
        }

        $lines[] = '';
        $lines[] = 'MATERIALS USED TODAY';
        if ($report['materialsUsed'] === []) {
            $lines[] = 'No materials recorded on sessions today.';
        } else {
            foreach ($report['materialsUsed'] as $m) {
                $left = $m['stockLeft'] === null ? 'n/a' : (string) $m['stockLeft'];
                $lines[] = sprintf(
                    '- %s | used: %s %s | cost: %s %s | stock left: %s',
                    $m['materialName'],
                    $m['quantityUsed'],
                    $m['unit'] ?: 'unit',
                    number_format((float) $m['totalCost'], 2),
                    $currency,
                    $left
                );
            }
        }

        $lines[] = '';
        $lines[] = 'STOCK LEFT (materials touched today + low stock)';
        if ($report['stockSnapshot'] === []) {
            $lines[] = 'No tracked stock to report.';
        } else {
            foreach ($report['stockSnapshot'] as $row) {
                $flag = ! empty($row['isLowStock']) ? ' [LOW]' : '';
                $lines[] = sprintf(
                    '- %s | left: %s %s | used today: %s%s',
                    $row['name'],
                    $row['stockLeft'] === null ? 'n/a' : $row['stockLeft'],
                    $row['unit'] ?: 'unit',
                    $row['quantityUsedToday'],
                    $flag
                );
            }
        }

        return implode("\n", $lines);
    }

    private function paymentAmount(SessionRecord $s): float
    {
        return (float) ($s->payment_amount ?? $s->service_price ?? 0);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildPatientRows(Collection $sessions): Collection
    {
        return $sessions
            ->groupBy(fn (SessionRecord $s) => $s->patientFile?->patient?->uuid ?: ('session-'.$s->id))
            ->map(function (Collection $group) {
                /** @var SessionRecord $first */
                $first = $group->first();
                $patient = $first->patientFile?->patient;

                $sessionRows = $group->map(function (SessionRecord $s) {
                    return [
                        'sessionId'     => $s->uuid,
                        'serviceName'   => $s->service_name,
                        'doctorName'    => $s->patientFile?->doctor?->name ?? $s->performed_by,
                        'amount'        => round($this->paymentAmount($s), 2),
                        'paymentMethod' => $s->payment_method,
                        'paidAt'        => $s->payment_confirmed_at?->toIso8601String(),
                    ];
                })->values()->all();

                return [
                    'patientId'     => $patient?->uuid,
                    'patientName'   => $patient?->name ?? 'Unknown patient',
                    'patientPhone'  => $patient?->phone,
                    'sessionsCount' => $group->count(),
                    'totalPaid'     => round((float) $group->sum(fn (SessionRecord $s) => $this->paymentAmount($s)), 2),
                    'cashPaid'      => round((float) $group->where('payment_method', 'cash')->sum(fn (SessionRecord $s) => $this->paymentAmount($s)), 2),
                    'visaPaid'      => round((float) $group->where('payment_method', 'visa')->sum(fn (SessionRecord $s) => $this->paymentAmount($s)), 2),
                    'sessions'      => $sessionRows,
                ];
            })
            ->sortBy('patientName')
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildMaterialsUsed(Collection $sessions, string $date): Collection
    {
        $usages = $sessions->flatMap(fn (SessionRecord $s) => $s->materialUsages);

        if ($usages->isEmpty()) {
            $usages = SessionMaterialUsage::query()
                ->whereHas('sessionRecord', fn ($q) => $q->whereDate('date', $date))
                ->with('material')
                ->get();
        }

        return $usages
            ->groupBy(fn (SessionMaterialUsage $u) => $u->material_id ?: ('name:'.$u->material_name))
            ->map(function (Collection $group) {
                /** @var SessionMaterialUsage $first */
                $first = $group->first();
                $material = $first->material;

                return [
                    'materialId'    => $material?->uuid,
                    'materialName'  => $material?->name ?? $first->material_name,
                    'unit'          => $material?->unit,
                    'quantityUsed'  => round((float) $group->sum('quantity'), 3),
                    'totalCost'     => round((float) $group->sum('total_price'), 2),
                    'stockLeft'     => $material?->stock_quantity,
                    'isLowStock'    => $material !== null
                        && $material->stock_quantity !== null
                        && $material->type === 'material'
                        && $material->stock_quantity <= app(LowStockAlertService::class)->threshold(),
                ];
            })
            ->sortByDesc('quantityUsed')
            ->values();
    }

    /**
     * Stock left for materials used today, plus any other low-stock materials.
     *
     * @param  Collection<int, array<string, mixed>>  $materialsUsed
     * @return Collection<int, array<string, mixed>>
     */
    private function buildStockSnapshot(Collection $materialsUsed): Collection
    {
        $usedByUuid = $materialsUsed
            ->filter(fn ($m) => ! empty($m['materialId']))
            ->keyBy('materialId');

        $tracked = MaterialOrTool::query()
            ->where('type', 'material')
            ->whereNotNull('stock_quantity')
            ->orderBy('name')
            ->get();

        $rows = $tracked->map(function (MaterialOrTool $m) use ($usedByUuid) {
            $usedToday = (float) ($usedByUuid[$m->uuid]['quantityUsed'] ?? 0);

            return [
                'materialId'         => $m->uuid,
                'name'               => $m->name,
                'unit'               => $m->unit,
                'stockLeft'          => $m->stock_quantity,
                'quantityUsedToday'  => $usedToday,
                'isLowStock'         => $m->stock_quantity !== null
                    && $m->stock_quantity <= app(LowStockAlertService::class)->threshold(),
            ];
        });

        // Prefer items used today, then low stock; otherwise keep a short stock list
        $priority = $rows
            ->filter(fn ($r) => $r['quantityUsedToday'] > 0 || $r['isLowStock'])
            ->values();

        if ($priority->isNotEmpty()) {
            return $priority->sortBy([
                ['isLowStock', 'desc'],
                ['name', 'asc'],
            ])->values();
        }

        return $rows->take(25)->values();
    }
}
