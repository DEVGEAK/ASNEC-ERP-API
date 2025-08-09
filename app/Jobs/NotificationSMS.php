<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotificationSMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private string $phone;
    private string $content;

    /**
     * Create a new job instance.
     */
    public function __construct(string $phone, string $content)
    {
        $this->phone = $phone;
        $this->content = $content;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        sendSMSC($this->phone, $this->content);
    }
}
