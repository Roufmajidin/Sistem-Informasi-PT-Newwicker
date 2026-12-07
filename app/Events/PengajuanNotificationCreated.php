<?php
namespace App\Events;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
class PengajuanNotificationCreated implements ShouldBroadcastNow {
 public function __construct(public int $recipientId, public array $notification) {}
 public function broadcastOn(): array { return [new PrivateChannel('pengajuan.user.'.$this->recipientId)]; }
 public function broadcastAs(): string { return 'notification.created'; }
 public function broadcastWith(): array { return $this->notification; }
}
