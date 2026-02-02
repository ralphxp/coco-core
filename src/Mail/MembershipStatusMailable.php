<?php

namespace Codizium\CocoCore\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipStatusMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public string $organizationName;
    public string $status;
    public string $message;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $userName,
        string $organizationName,
        string $status,
        string $message
    ) {
        $this->userName = $userName;
        $this->organizationName = $organizationName;
        $this->status = $status;
        $this->message = $message;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        $subject = $this->status === 'approved' 
            ? 'Membership Approved - ' . config('app.name')
            : 'Membership Request Declined - ' . config('app.name');

        return $this->subject($subject)
            ->view('coco-core::emails.membership-status')
            ->with([
                'userName' => $this->userName,
                'organizationName' => $this->organizationName,
                'status' => $this->status,
                'message' => $this->message,
            ]);
    }
}
