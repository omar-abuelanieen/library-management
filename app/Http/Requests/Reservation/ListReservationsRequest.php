<?php
// app/Http/Requests/Reservation/ListReservationsRequest.php
namespace App\Http\Requests\Reservation;

use App\Enums\ReservationStatus;
use App\Http\Requests\Pagination\ListCategoriesRequest;
use Illuminate\Validation\Rule;

class ListReservationsRequest extends ListCategoriesRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'status' => ['sometimes', Rule::enum(ReservationStatus::class)],
            'user_id' => ['sometimes', 'integer', 'min:1'],   // للموظف بس، والعضو بيتجاهله
        ]);
    }
}