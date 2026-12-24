<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckOutRequest;
use App\Http\Resources\BorrowingResource;
use App\Models\Copy;
use App\Models\User;
use App\Services\BorrowingService;

class CheckoutController extends Controller
{
    public function __invoke(CheckOutRequest $request, BorrowingService $borrowings): BorrowingResource
    {
        abort_unless($request->user()->can('circulation.manage'), 403);

        $borrowing = $borrowings->checkoutDirect(
            User::findOrFail($request->validated('user_id')),
            Copy::findOrFail($request->validated('copy_id')),
            $request->user(),
        );

        return new BorrowingResource($borrowing->load('copy'));
    }
}
