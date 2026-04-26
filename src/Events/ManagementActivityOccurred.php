<?php

namespace Codizium\Core\Events;

use Codizium\Core\Models\ManagementAuditLog;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ManagementActivityOccurred implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $log;

    public function __construct(ManagementAuditLog $log)
    {
        $this->log = $log->load('user');
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("admin.activity.{$this->log->organization_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ManagementActivityOccurred';
    }
}
