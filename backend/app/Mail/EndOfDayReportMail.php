<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EndOfDayReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $clinic,
        public string $date,
        public string $bodyText
    ) {
    }

    public function build(): self
    {
        return $this->subject("{$this->clinic} end of day report — {$this->date}")
            ->html('<pre>'.e($this->bodyText).'</pre>');
    }
}
