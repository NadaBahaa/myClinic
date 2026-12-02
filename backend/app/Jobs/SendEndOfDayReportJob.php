<?php

namespace App\Jobs;

use App\Mail\EndOfDayReportMail;
use App\Models\Setting;
use App\Services\EndOfDayReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendEndOfDayReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public ?string $date = null)
    {
    }

    public function handle(EndOfDayReportService $reports): void
    {
        $date = $this->date ?: now()->toDateString();
        $raw = (string) Setting::get('eod_report_emails', '');
        $emails = collect(preg_split('/[,;\s]+/', $raw) ?: [])
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        if ($emails === []) {
            Log::info('End-of-day report skipped: no recipient emails configured.');

            return;
        }

        $report = $reports->build($date);
        $body = $reports->toPlainText($report);
        $clinic = $report['clinic'];

        foreach ($emails as $email) {
            Mail::to($email)->send(new EndOfDayReportMail($clinic, $date, $body));
        }
    }
}
