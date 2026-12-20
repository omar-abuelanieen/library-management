<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\PaymobWebhookProcessor;
use App\Models\WebhookEvent;

#[Signature('app:retry-webhooks')]
#[Description('Command description')]
class RetryWebhooks extends Command
{
    /**
     * Execute the console command.
     */
   
    protected $signature = 'webhooks:retry';
protected $description = 'Retry webhook events whose processing failed';

public function handle(): int
{
    $processor = app()->make('App\\Services\\PaymobWebhookProcessor');

    WebhookEvent::where('status', 'failed')
        ->where('attempts', '<', 10)
        ->orderBy('id')
        ->limit(100)
        ->get()
        ->each(fn (WebhookEvent $e) => $processor->handle($e));

    return self::SUCCESS;
}
}
