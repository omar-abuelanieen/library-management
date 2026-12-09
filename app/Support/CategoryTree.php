<?php
// app/Support/CategoryTree.php
namespace App\Support;

use Illuminate\Support\Facades\DB;

class CategoryTree
{
    // هل $candidateId هو نفسه $rootId أو واحد من أحفاده؟
    // بنطلع من المرشح لفوق (أجداده)، ولو لقينا $rootId في الطريق يبقى هو جوه الشجرة
    public static function isInSubtree(int $candidateId, int $rootId): bool
    {
        $rows = DB::select(
            'WITH RECURSIVE ancestors (id, parent_id) AS (
                SELECT id, parent_id FROM categories WHERE id = ?
                UNION
                SELECT c.id, c.parent_id FROM categories c JOIN ancestors a ON c.id = a.parent_id
            )
            SELECT 1 AS found FROM ancestors WHERE id = ? LIMIT 1',
            [$candidateId, $rootId],
        );

        return $rows !== [];
    }

    // التصنيف نفسه وكل أحفاده (هنحتاجها في البحث بالتصنيف)
    public static function subtreeIds(int $rootId): array
    {
        $rows = DB::select(
            'WITH RECURSIVE subtree (id) AS (
                SELECT id FROM categories WHERE id = ?
                UNION
                SELECT c.id FROM categories c JOIN subtree s ON c.parent_id = s.id
            )
            SELECT id FROM subtree',
            [$rootId],
        );

        return array_map(fn ($row) => (int) $row->id, $rows);
    }
}
