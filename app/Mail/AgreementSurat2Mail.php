<?php

namespace App\Mail;

use App\Mail\Concerns\RendersAgreementLetters;
use App\Models\TrAgreement;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AgreementSurat2Mail extends Mailable
{
    use Queueable, SerializesModels, RendersAgreementLetters;

    public $agreement;

    public $surat1SentDate;

    /**
     * $surat1SentDate is when Surat 1 actually went out. There's no column
     * yet recording that (the H+14/H+14/H+7 engine isn't built), so callers
     * without a real value should pass psm_or_addendum_delivery_date + 14
     * days — the date Surat 1 should have gone out under the rule — rather
     * than leave this null.
     */
    public function __construct(
        TrAgreement $agreement,
        $surat1SentDate
    ) {
        $this->agreement = $agreement;
        $this->surat1SentDate = $surat1SentDate;
    }

    public function build()
    {
        $sentAt = now();

        // PSM (Mall) / OLA (Office) / Addendum get the "Permohonan Pengembalian" wording; everything else keeps the reminder text.
        $data = $this->psmOlaEmailData($this->agreement, withAddendum: true) + [
            'systemLabel' => 'Legal Agreement',
            'kind' => 2,
            'letterDate' => $sentAt,
            'letterPartial' => 'pages.legal-agreement.pdf.partials.surat1-psm-ola',
            // Same 7-day window the Surat 2 PDF prints as "Batas Pengembalian".
            'deadline' => $sentAt->copy()->addDays(7),
        ];
        $docLabel = $data['docLabel'];

        $mail = $this
            ->subject(
                '[LEGAL AGREEMENT][SURAT 2] '
                . $this->agreement->agreement_id
                . ($docLabel
                    ? ' - Permohonan Pengembalian '.($docLabel === 'Addendum' ? $docLabel : 'Perjanjian Sewa Menyewa (“'.$docLabel.'”)')
                    : ' - Pengingat Terakhir Pengembalian Dokumen PSM/Addendum')
            )
            ->view($docLabel ? 'emails.agreement-letter' : 'emails.agreement-surat2')
            ->with($data);

        $mail->attachData(
            $this->renderSurat2Pdf($this->agreement, $sentAt, $this->surat1SentDate),
            'Surat-2-'.$this->agreement->agreement_id.'.pdf',
            ['mime' => 'application/pdf']
        );

        $mail->attachData(
            $this->renderSurat1Pdf($this->agreement, $this->surat1SentDate),
            'Surat-1-'.$this->agreement->agreement_id.'.pdf',
            ['mime' => 'application/pdf']
        );

        // Both the PSM and the OLA letter list the proof of delivery under "Lampiran", so it
        // goes with Surat 2 as well.
        $tandaTerima = $this->findLatestAttachmentByLabel($this->agreement, 'Bukti Pengiriman');
        $file = $tandaTerima ? $this->downloadAgreementAttachmentFile($tandaTerima) : null;

        if ($file) {
            $mail->attachData(
                $file['content'],
                'Tanda-Terima-'.$this->agreement->agreement_id.'.'.$file['ext'],
                ['mime' => $file['mime']]
            );
        }

        return $mail;
    }
}
