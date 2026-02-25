<?php

namespace Codizium\Core\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LoginNotificationMailable extends Mailable
{
    use Queueable, SerializesModels;

    public array $deviceInfo;
    public string $loginTime;
    public string $userName;

    /**
     * Create a new message instance.
     */
    public function __construct(array $deviceInfo, string $loginTime, string $userName)
    {
        $this->deviceInfo = $deviceInfo;
        $this->loginTime = $loginTime;
        $this->userName = $userName;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this->subject('New Login Detected - ' . config('app.name'))
            ->view('codizium-core::emails.login-notification')
            ->with([
                'deviceInfo' => $this->deviceInfo,
                'loginTime' => $this->loginTime,
                'userName' => $this->userName,
            ]);
    }
}
