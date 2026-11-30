<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantBlastMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param string $content HTML that has already been cleaned */
    public function __construct(
        public string $mailSubject,
        public string $content,
        public string $senderName,
        public string $senderEmail,
    ) {
    }

    public function build()
    {
        // replies go to the sender the recipient sees
        return $this->from($this->senderEmail, $this->senderName)
            ->subject($this->mailSubject)
            ->view('emails.tenant-blast');
    }
}
