<?php

namespace App\Console\Commands;

use App\Services\FineService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('borrowings:mark-lost')]
#[Description('Mark overdue borrowings past their lost limit as lost')]
class MarkLostBorrowings extends Command
{
    public function handle(FineService $fines): int
    {
        $count = $fines->autoMarkLost();

        $this->info("Marked {$count} borrowing(s) as lost.");

        return self::SUCCESS;
    }
}
