<?php

namespace Codizium\CocoCore\Jobs;

use Codizium\CocoCore\Mail\LoginNotificationMailable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendLoginNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 3;
    public int $timeout = 60;

    protected string $email;
    protected array $deviceInfo;
    protected string $loginTime;
    protected string $userName;

    /**
     * Create a new job instance.
     */
    public function __construct(
        string $email,
        array $deviceInfo,
        string $loginTime,
        string $userName
    ) {
        $this->email = $email;
        $this->deviceInfo = $deviceInfo;
        $this->loginTime = $loginTime;
        $this->userName = $userName;

        $this->onQueue('notifications');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $mailable = new LoginNotificationMailable(
            $this->deviceInfo,
            $this->loginTime,
            $this->userName
        );

        Mail::to($this->email)->queue($mailable);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['login-notification', 'email'];
    }
}
