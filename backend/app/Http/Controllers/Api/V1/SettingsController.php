<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public const CURRENCIES = ['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP'];

    public function index(): JsonResponse
    {
        $reminderDays = (int) Setting::get('reminder_days_before', 1);
        $reminderDays = $reminderDays < 1 ? 1 : ($reminderDays > 14 ? 14 : $reminderDays);
        $currency = strtoupper((string) Setting::get('currency', 'EGP'));
        if (! in_array($currency, self::CURRENCIES, true)) {
            $currency = 'EGP';
        }

        return response()->json([
            'reminderDaysBefore' => $reminderDays,
            'currency'           => $currency,
            'currencies'         => self::CURRENCIES,
            'eodReportEmails'    => (string) Setting::get('eod_report_emails', ''),
            'clinicName'         => (string) Setting::get('clinic_name', 'Beauty Clinic'),
            'lowStockThreshold'  => max(0, min(10000, (int) Setting::get('low_stock_threshold', 5))),
            'mailFromAddress'    => (string) config('mail.from.address'),
            'mailFromName'       => (string) config('mail.from.name'),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if ($request->has('reminderDaysBefore')) {
            $days = (int) $request->reminderDaysBefore;
            $days = $days < 1 ? 1 : ($days > 14 ? 14 : $days);
            Setting::set('reminder_days_before', (string) $days);
        }

        if ($request->has('currency')) {
            $currency = strtoupper((string) $request->currency);
            if (! in_array($currency, self::CURRENCIES, true)) {
                abort(422, 'Unsupported currency.');
            }
            Setting::set('currency', $currency);
        }

        if ($request->has('eodReportEmails')) {
            $raw = (string) $request->eodReportEmails;
            $emails = collect(preg_split('/[,;\s]+/', $raw) ?: [])
                ->map(fn ($e) => trim($e))
                ->filter()
                ->unique();
            foreach ($emails as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    abort(422, "Invalid email: {$email}");
                }
            }
            Setting::set('eod_report_emails', $emails->implode(', '));
        }

        if ($request->has('clinicName')) {
            Setting::set('clinic_name', trim((string) $request->clinicName) ?: 'Beauty Clinic');
        }

        if ($request->has('lowStockThreshold')) {
            $threshold = (int) $request->lowStockThreshold;
            $threshold = max(0, min(10000, $threshold));
            Setting::set('low_stock_threshold', (string) $threshold);
        }

        return response()->json(['message' => 'Settings updated', ...$this->index()->getData(true)]);
    }
}
