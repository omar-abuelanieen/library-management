<?php
// app/Services/LedgerReconciler.php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class LedgerReconciler
{
    // عدد المتاح المخزّن على الكتاب مقابل مجموع حركات الـ ledger للكتاب
    // (الكتاب اللي مالوش حركات مجموعه 0)
    private const TITLE_COUNTS = <<<'SQL'
        SELECT t.id AS title_id, t.available_copies_count AS stored, COALESCE(l.total, 0) AS expected
        FROM titles t
        LEFT JOIN (
            SELECT title_id, SUM(available_delta) AS total
            FROM ledger_entries
            GROUP BY title_id
        ) l ON l.title_id = t.id
        WHERE t.available_copies_count <> COALESCE(l.total, 0)
    SQL;
    private const COPY_STATUSES = <<<'SQL'
        SELECT c.id AS copy_id, c.status AS stored, e.status_after AS expected
        FROM copies c
        LEFT JOIN ledger_entries e ON e.id = (SELECT MAX(id) FROM ledger_entries WHERE copy_id = c.id)
        WHERE e.id IS NULL OR c.status <> e.status_after
    SQL;

    public function titleCounts(int $limit): array
    {
        return $this->run(self::TITLE_COUNTS, 'title_id', $limit);
    }

    public function copyStatuses(int $limit): array
    {
        return $this->run(self::COPY_STATUSES, 'copy_id', $limit);
    }

    private function run(string $sql, string $orderBy, int $limit): array
    {
        $total = (int) DB::scalar("SELECT COUNT(*) FROM ({$sql}) mismatches");

        $rows = $total === 0
            ? []
            : DB::select("{$sql} ORDER BY {$orderBy} LIMIT ?", [$limit]);

        return [
            'total' => $total,
            'rows' => array_map(fn ($row) => (array) $row, $rows),
        ];
    }
}
