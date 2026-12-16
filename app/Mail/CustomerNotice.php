<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** Thư thông báo tuỳ chọn (nhắc lịch, ưu đãi, tin mới). Luôn có đường dẫn tới Cài đặt để tắt. */
class CustomerNotice extends Mailable
{
    /** @param list<string> $paragraphs @param list<array{title:string,detail:string}> $items */
    public function __construct(public string $mailSubject, public string $heading, public array $paragraphs, public array $items = [],
        public ?string $ctaLabel = null, public ?string $ctaUrl = null, public string $kind = 'trip_reminders') {}

    public function build()
    {
        return $this->subject($this->mailSubject)->view('emails.notice');
    }
}
