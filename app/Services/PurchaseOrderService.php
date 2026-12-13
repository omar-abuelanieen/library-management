<?php
// app/Services/PurchaseOrderService.php
namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\ConflictException;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Enums\CopyAcquisition;
use App\Models\Title;

use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function create(array $data, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $user) {
            $this->lockActiveSupplier($data['supplier_id']);

            $order = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'status'      => PurchaseOrderStatus::Draft,
                'created_by'  => $user->id,
            ]);

            $order->lines()->createMany($data['lines']);

            return $order;
        });
    }

    public function update(PurchaseOrder $order, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $data) {
            $order = $this->lockOrder($order, [PurchaseOrderStatus::Draft], 'Only a draft order can be edited.');

            if (isset($data['supplier_id']) && (int) $data['supplier_id'] !== $order->supplier_id) {
                $this->lockActiveSupplier($data['supplier_id']);
                $order->update(['supplier_id' => $data['supplier_id']]);
            }

            if (isset($data['lines'])) {
                $order->lines()->delete();          // أبسط من مقارنة سطر بسطر
                $order->lines()->createMany($data['lines']);
            }

            return $order;
        });
    }

    public function place(PurchaseOrder $order, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = $this->lockOrder($order, [PurchaseOrderStatus::Draft], 'Only a draft order can be placed.');

            if (! $order->lines()->exists()) {
                throw new ConflictException('An order without lines cannot be placed.', 'purchase_order_empty');
            }

            $this->lockActiveSupplier($order->supplier_id);   // مورد اتأرشف بعد المسودة؟ ممنوع

            $order->update([
                'status'    => PurchaseOrderStatus::Ordered,
                'placed_by' => $user->id,
                'placed_at' => now(),
            ]);

            return $order;
        });
    }

    public function cancel(PurchaseOrder $order, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = $this->lockOrder(
                $order,
                [PurchaseOrderStatus::Draft, PurchaseOrderStatus::Ordered],
                'Only a draft or ordered order can be cancelled.',
            );

            $order->update([
                'status'       => PurchaseOrderStatus::Cancelled,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
            ]);

            return $order;
        });
    }

    // بيقفل صف الأمر، وبيقرا حالته من الداتابيز (مش من النسخة اللي اتحمّلت قبل القفل)
    private function lockOrder(PurchaseOrder $order, array $allowed, string $message): PurchaseOrder
    {
        $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

        if (! in_array($locked->status, $allowed, true)) {
            throw new ConflictException($message, 'purchase_order_invalid_status');
        }

        return $locked;
    }

    // الـ query العادي بيستبعد المؤرشفين، فلو مورد اتأرشف هيطلع not found
    private function lockActiveSupplier(int $supplierId): void
    {
        $supplier = Supplier::whereKey($supplierId)->lockForUpdate()->first();

        if ($supplier === null) {
            throw new ConflictException('The supplier no longer exists.', 'supplier_not_found');
        }
    }
    public function __construct(private InventoryService $inventory) {}

public function receive(PurchaseOrder $order, User $user): PurchaseOrder
{
    return DB::transaction(function () use ($order, $user) {
        // 1) قفل الأمر وقراءة حالته الحقيقية: لو اتستلم قبل كده (حتى في نفس اللحظة) هيترفض
        $locked = $this->lockOrder(
            $order,
            [PurchaseOrderStatus::Ordered],
            'Only an ordered order can be received.',
        );

        $lines = $locked->lines()->orderBy('id')->get();

        // 2) قفل كل التايتلز بترتيب id ثابت، عشان استلامين متزامنين مايعملوش deadlock
        Title::withTrashed()
            ->whereIn('id', $lines->pluck('title_id')->unique()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        // 3) نسخة لكل وحدة: كل نسخة ليها رقمها في السطر وسطر ledger
        foreach ($lines as $line) {
            for ($unit = 1; $unit <= $line->quantity; $unit++) {
                $this->inventory->addCopy([
                    'title_id'               => $line->title_id,
                    'acquisition'            => CopyAcquisition::Purchased,
                    'purchase_order_line_id' => $line->id,
                    'unit_number'            => $unit,
                ], $user, $locked);
            }
        }

        // 4) قلب الأمر لـ Received وتسجيل مين وإمتى
        $locked->update([
            'status'      => PurchaseOrderStatus::Received,
            'received_by' => $user->id,
            'received_at' => now(),
        ]);

        return $locked;
    });
}
}
