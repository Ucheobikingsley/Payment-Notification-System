<?php

namespace App\Console\Commands;

use App\Events\TestWebSocketEvent;
use Illuminate\Console\Command;

class TestWebSocket extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:websocket {message?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test WebSocket broadcasting by dispatching a test event';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $message = $this->argument('message') ?? 'Test WebSocket event at ' . now()->toTimeString();
        
        $this->info("Dispatching test WebSocket event: {$message}");
        
        try {
            event(new TestWebSocketEvent($message, now()->toISOString()));
            $this->info('✅ Test event dispatched successfully!');
            $this->info('Check your browser console for the event.');
        } catch (\Exception $e) {
            $this->error('❌ Failed to dispatch test event: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
        }
        
        return 0;
    }
}
