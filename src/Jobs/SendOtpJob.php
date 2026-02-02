<?php

namespace Codizium\CocoCore\Jobs;

use Codizium\CocoCore\Mail\OtpMailable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 3;
    public int $timeout = 60;

    protected string $email;
    protected string $otp;
    protected string $userName;
    protected string $purpose;

    /**
     * Create a new job instance.
     */
    public function __construct(
        string $email,
        string $otp,
        string $userName,
        string $purpose = 'Authentication'
    ) {
        $this->email = $email;
        $this->otp = $otp;
        $this->userName = $userName;
        $this->purpose = $purpose;

        $this->onQueue('notifications');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $mailable = new OtpMailable(
            $this->otp,
            $this->userName,
            $this->purpose
        );

        Mail::to($this->email)->queue($mailable);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['otp', 'email'];
    }
}
