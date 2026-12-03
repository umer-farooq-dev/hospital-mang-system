<?php

namespace App\Mail;

use App\Models\ExamOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Validated results of an exam request, as a PDF, with the images and files attached to them. */
class ExamResultMail extends Mailable
{
    use Queueable, SerializesModels;

    // attached files above this total are left out (most mail servers refuse more than 10-25 MB)
    const MAX_FILES_BYTES = 8 * 1024 * 1024;

    public function __construct(public ExamOrder $order, public string $pdf, public ?string $note = null)
    {
    }

    public function build(): static
    {
        $mail = $this->subject(__('messages.lab.mail_subject', ['hospital' => getAppName(), 'date' => $this->order->ordered_at?->format('d/m/Y')]))
            ->view('emails.exam_result', ['order' => $this->order, 'note' => $this->note])
            ->attachData($this->pdf, 'resultats-'.$this->order->id.'.pdf', ['mime' => 'application/pdf']);
        $size = 0;
        foreach ($this->order->items->whereIn('status', ['validated', 'released']) as $item) {
            foreach ($item->getMedia(\App\Models\ExamOrderItem::FILES) as $media) {
                if (is_file($media->getPath()) && ($size += $media->size) <= self::MAX_FILES_BYTES) {
                    $mail->attach($media->getPath(), ['as' => $media->file_name, 'mime' => $media->mime_type]);
                }
            }
        }

        return $mail;
    }
}
