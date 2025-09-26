<?php

namespace App\Events;

use App\Models\Sites;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SiteCreationRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(Sites $site, bool $siteIsNew, string $gitRepo, string $gitBranch)
    {
        $this->site = $site;
        $this->siteIsNew = $siteIsNew;
        $this->gitRepo = $gitRepo;
        $this->gitBranch = $gitBranch;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
