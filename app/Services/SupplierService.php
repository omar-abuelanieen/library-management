<?php
namespace App\Services;

use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SupplierService
{
    public function create(array $data): Supplier
    {
        return Supplier::create($data);
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);

        return $supplier;
    }

    public function delete(Supplier $supplier): void
    {
        DB::transaction(function () use ($supplier) {
            $locked = Supplier::whereKey($supplier->id)->lockForUpdate()->firstOrFail();

            if ($locked->purchaseOrders()->exists()) {
                $locked->delete();
            } else {
                $locked->forceDelete();
            }
        });
    }
}
