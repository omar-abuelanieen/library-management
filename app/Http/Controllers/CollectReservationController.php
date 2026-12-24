<?php

namespace App\Http\Controllers;

use App\Http\Resources\BorrowingResource;
use App\Models\Reservation;
use App\Services\BorrowingService;
use Illuminate\Http\Request;

class CollectReservationController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation, BorrowingService $borrowings): BorrowingResource
    {
        abort_unless($request->user()->can('circulation.manage'), 403);

        $borrowing = $borrowings->checkoutReservation($reservation, $request->user());

        return new BorrowingResource($borrowing->load('copy'));
    }
}
