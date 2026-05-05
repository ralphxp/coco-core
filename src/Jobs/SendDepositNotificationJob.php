<?php

namespace Codizium\Core\Jobs;

use Codizium\Core\Mail\DepositNotificationMailable;
use Codizium\Core\Models\User;
use Codizium\Core\Services\FcmNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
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

        // Send push notification first
        $this->sendPushNotification($user);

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
     * Send push notification to user.
     */
    protected function sendPushNotification(User $user): void
    {
        try {
            if (empty($user->fcm_token)) {
                Log::info('No push token found for deposit notification', [
                    'user_id' => $this->userId,
                    'transaction_id' => $this->transactionId
                ]);
                return;
            }

            $fcm = new FcmNotificationService();
            $senderName = $user->name ?? 'Swapp';
            $amount = '₦' . number_format($this->amount, 2);
            $body = "You have receive {$amount} from {$senderName} for deposit";

            $fcm->sendToDevice(
                $user->fcm_token,
                'Deposit Received',
                $body,
                [
                    'type' => 'deposit',
                    'transaction_id' => $this->transactionId,
                    'amount' => (string) $this->amount,
                    'new_balance' => (string) $this->newBalance,
                    'sender_name' => $senderName,
                ]
            );

            Log::info('Deposit push notification sent', [
                'user_id' => $this->userId,
                'transaction_id' => $this->transactionId
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to send deposit push notification', [
                'user_id' => $this->userId,
                'transaction_id' => $this->transactionId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['deposit-notification', 'email', 'user:' . $this->userId];
    }
}
