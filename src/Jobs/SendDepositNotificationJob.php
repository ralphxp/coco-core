<?php

namespace Codizium\CocoCore\Jobs;

use Codizium\CocoCore\Mail\DepositNotificationMailable;
use Codizium\CocoCore\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendDepositNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 3;
    public int $timeout = 60;

    protected int $userId;
    protected float $amount;
    protected string $accountNumber;
    protected string $transactionId;
    protected float $newBalance;
    protected string $depositTime;

    /**
     * Create a new job instance.
     */
    public function __construct(
        int $userId,
        float $amount,
        string $accountNumber,
        string $transactionId,
        float $newBalance,
        string $depositTime
    ) {
        $this->userId = $userId;
        $this->amount = $amount;
        $this->accountNumber = $accountNumber;
        $this->transactionId = $transactionId;
        $this->newBalance = $newBalance;
        $this->depositTime = $depositTime;

        // Queue on default as requested
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $user = User::find($this->userId);

        if (!$user || empty($user->email)) {
            return;
        }

        $mailable = new DepositNotificationMailable(
            $user->name ?? 'Customer',
            $this->amount,
            $this->accountNumber,
            $this->transactionId,
            number_format($this->newBalance, 2),
            $this->depositTime
        );

        $email = app()->environment('production')?$user->email:'raphapanchi@gmail.com';

        Mail::to($email)->queue($mailable);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['deposit-notification', 'email', 'user:' . $this->userId];
    }
}
