<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Payment $payment,
        public string $oldStatus,
        public string $newStatus
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            // Broadcast to single payments channel that all users can access
            // Using public channel since we want all authenticated users to access it
            new Channel('payments'),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        // Load both sender and recipient with fresh balances
        $sender = $this->payment->sender()->first();
        $recipient = $this->payment->recipient()->first();
        
        $broadcastData = [
            'payment_id' => $this->payment->id,
            'sender_id' => $this->payment->sender_id,
            'recipient_id' => $this->payment->recipient_id,
            'sender_name' => $sender ? $sender->name : 'Unknown',
            'recipient_name' => $recipient ? $recipient->name : 'Unknown',
            'amount' => $this->payment->amount,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'timestamp' => now()->toISOString(),
            'sender_balance' => $sender ? $sender->balance : 0,
            'recipient_balance' => $recipient ? $recipient->balance : 0,
        ];
        
        // Log what we're broadcasting for debugging
        \Log::info('Broadcasting PaymentStatusChanged event', [
            'channels' => ['payments'],
            'data' => $broadcastData,
            'payment_exists' => $this->payment ? 'yes' : 'no',
            'sender_exists' => $sender ? 'yes' : 'no',
            'recipient_exists' => $recipient ? 'yes' : 'no',
        ]);
        
        \Log::info('Event will be broadcast on channel: payments');
        
        return $broadcastData;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'payment.status.changed';
    }
}
