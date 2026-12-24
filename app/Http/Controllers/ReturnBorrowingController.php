<?php

namespace App\Http\Controllers;

use App\Http\Resources\BorrowingResource;
use App\Models\Borrowing;
use App\Services\FineService;
use App\Http\Requests\ReturnBorrowingRequest;
use Illuminate\Http\Request;

class ReturnBorrowingController extends Controller
{
public function __invoke(ReturnBorrowingRequest $request, Borrowing $borrowing, FineService $fines): BorrowingResource
{
    abort_unless($request->user()->can('circulation.manage'), 403);

    $damaged = $request->boolean('is_damaged');

    $returned = $fines->returnBook(
        $borrowing,
        $request->user(),
        $damaged ? $request->integer('damage_amount_minor') : null,
        $damaged ? $request->validated('damage_reason') : null,
    );

    return new BorrowingResource($returned->load(['copy', 'fines.reversal']));
}
}
