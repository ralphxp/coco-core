<?php

namespace Codizium\CocoCore\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DepositNotificationMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public float $amount;
    public string $accountNumber;
    public string $transactionId;
    public string $newBalance;
    public string $depositTime;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $userName,
        float $amount,
        string $accountNumber,
        string $transactionId,
        string $newBalance,
        string $depositTime
    ) {
        $this->userName = $userName;
        $this->amount = $amount;
        $this->accountNumber = $accountNumber;
        $this->transactionId = $transactionId;
        $this->newBalance = $newBalance;
        $this->depositTime = $depositTime;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this->subject('Deposit Alert - ' . config('app.name'))
            ->view('coco-core::emails.deposit-notification')
            ->with([
                'userName' => $this->userName,
                'amount' => $this->amount,
                'accountNumber' => $this->accountNumber,
                'transactionId' => $this->transactionId,
                'newBalance' => $this->newBalance,
                'depositTime' => $this->depositTime,
            ]);
    }
}
