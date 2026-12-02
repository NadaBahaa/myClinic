<?php

namespace App\Console\Commands;

use App\Jobs\SendEndOfDayReportJob;
use Illuminate\Console\Command;

class SendEndOfDayReportCommand extends Command
{
    protected $signature = 'reports:end-of-day {--date=}';

    protected $description = 'Email the end-of-day sales report to admin-configured addresses';

    public function handle(): int
    {
        $date = $this->option('date') ?: now()->toDateString();
        SendEndOfDayReportJob::dispatchSync($date);
        $this->info("End-of-day report processed for {$date}.");

        return self::SUCCESS;
    }
}
