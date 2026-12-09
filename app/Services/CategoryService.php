<?php
// app/Services/CategoryService.php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Category;
use App\Support\CategoryTree;
use Closure;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function create(array $data): Category
    {
        return $this->withTreeLock(function () use ($data) {
            $parentId = $data['parent_id'] ?? null;

            if ($parentId !== null && ! Category::whereKey($parentId)->exists()) {
                throw new ConflictException('The parent category no longer exists.', 'category_not_found');
            }

            return Category::create(['parent_id' => $parentId] + $data['translations']);
        });
    }

    public function rename(Category $category, array $translations): Category
    {
        return DB::transaction(function () use ($category, $translations) {
            // fill بيحدّث الترجمة الموجودة أو يضيف الجديدة، ومبيمسحش ترجمات تانية
            $category->fill($translations)->save();

            return $category;
        });
    }

    public function move(Category $category, ?int $newParentId): Category
    {
        return $this->withTreeLock(function () use ($category, $newParentId) {
            // أول قراءة بعد القفل: الحالة الحالية من الـ database
            // مش النسخة اللي اتحمّلت قبل ما نمسك القفل (ممكن تكون قديمة)
            $category = Category::findOrFail($category->id);

            if ($newParentId !== null) {
                if (! Category::whereKey($newParentId)->exists()) {
                    throw new ConflictException('The target category no longer exists.', 'category_not_found');
                }

                if (CategoryTree::isInSubtree($newParentId, $category->id)) {
                    throw new ConflictException(
                        'A category cannot be moved under itself or its descendants.',
                        'category_cycle',
                    );
                }
            }

            $category->update(['parent_id' => $newParentId]);

            return $category;
        });
    }

    public function delete(Category $category): void
    {
        $this->withTreeLock(function () use ($category) {
            $category = Category::findOrFail($category->id);

            if ($category->children()->exists()) {
                throw new ConflictException('A category with sub-categories cannot be deleted.', 'category_has_children');
            }

            // withTrashed: الكتاب المحذوف soft لسه مربوط بالتصنيف (والـ foreign key هيرفض المسح)
            if ($category->titles()->withTrashed()->exists()) {
                throw new ConflictException('A category with titles cannot be deleted.', 'category_has_titles');
            }

            $category->delete();   // الترجمات بتتمسح من الـ foreign key (cascade)
        });
    }

    // أي عملية بتغيّر الشجرة بتتسلسل ورا بعض بقفل واحد للشجرة كلها
    private function withTreeLock(Closure $callback): mixed
    {
        // الصف بيتأكد من وجوده برا الـ transaction: INSERT IGNORE جواها بياخد lock
        // ممكن يعمل deadlock مع القفل اللي بعده. والـ exists() قراءة عادية مبتتعطلش
        if (! DB::table('tree_locks')->where('name', 'categories')->exists()) {
            DB::table('tree_locks')->insertOrIgnore(['name' => 'categories']);
        }

        return DB::transaction(function () use ($callback) {
            DB::table('tree_locks')->where('name', 'categories')->lockForUpdate()->first();

            return $callback();
        });
    }
}
