<?php

namespace Codizium\CocoCore\Jobs;

use Codizium\CocoCore\Mail\MembershipStatusMailable;
use Codizium\CocoCore\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendMembershipStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 3;
    public int $timeout = 60;

    protected string $userId;
    protected string $organizationName;
    protected string $status;
    protected string $customMessage;

    /**
     * Create a new job instance.
     */
    public function __construct(
        string $userId,
        string $organizationName,
        string $status,
        string $customMessage = ''
    ) {
        $this->userId = $userId;
        $this->organizationName = $organizationName;
        $this->status = $status;
        $this->customMessage = $customMessage;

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

        $message = $this->buildMessage();

        $mailable = new MembershipStatusMailable(
            $user->name ?? 'Member',
            $this->organizationName,
            $this->status,
            $message
        );

        $email = app()->environment('production') ? $user->email : 'raphapanchi@gmail.com';

        Mail::to($email)->queue($mailable);
    }

    /**
     * Build the email message based on status.
     */
    protected function buildMessage(): string
    {
        if (!empty($this->customMessage)) {
            return $this->customMessage;
        }

        if ($this->status === 'approved') {
            return "Congratulations! Your membership request has been approved. You now have access to all member features and benefits.";
        }

        return "Unfortunately, your membership request has been declined. If you believe this is a mistake, please contact the organization administrator.";
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['membership-status', 'email', 'user:' . $this->userId];
    }
}
