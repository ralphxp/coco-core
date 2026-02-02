<?php

namespace Codizium\CocoCore\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OtpMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;
    public string $userName;
    public string $purpose;

    /**
     * Create a new message instance.
     */
    public function __construct(string $otp, string $userName, string $purpose = 'Authentication')
    {
        $this->otp = $otp;
        $this->userName = $userName;
        $this->purpose = $purpose;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this->subject('Your ' . $this->purpose . ' Code - ' . config('app.name'))
            ->view('coco-core::emails.otp')
            ->with([
                'otp' => $this->otp,
                'userName' => $this->userName,
            ]);
    }
}
