<?php
// app/Console/Commands/ReconcileInventory.php
namespace App\Console\Commands;

use App\Services\LedgerReconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileInventory extends Command
{
    protected $signature = 'inventory:reconcile {--limit=50 : Maximum number of mismatches listed per check}';

    protected $description = 'Recalculate counts and copy statuses from the ledger and report any difference';

    public function handle(LedgerReconciler $reconciler): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $checks = [
            'Title available counts' => $reconciler->titleCounts($limit),
            'Copy statuses' => $reconciler->copyStatuses($limit),
        ];

        $mismatches = 0;

        foreach ($checks as $name => $result) {
            $mismatches += $result['total'];

            if ($result['total'] === 0) {
                $this->info("{$name}: OK");

                continue;
            }

            $this->error("{$name}: {$result['total']} mismatch(es)");
            $this->table(array_keys($result['rows'][0]), $result['rows']);

            $hidden = $result['total'] - count($result['rows']);

            if ($hidden > 0) {
                $this->line("... and {$hidden} more (raise --limit to list them)");
            }
        }

        Log::log($mismatches === 0 ? 'info' : 'error', 'Inventory reconciliation finished', [
            'mismatches' => $mismatches,
            'totals' => array_map(fn ($result) => $result['total'], $checks),
            'samples' => $mismatches === 0 ? null : array_map(fn ($result) => $result['rows'], $checks),
        ]);

        return $mismatches === 0 ? self::SUCCESS : self::FAILURE;
    }
}
