<?php

namespace App\Http\Controllers;

use App\Http\Resources\BorrowingResource;
use App\Models\Borrowing;
use App\Services\FineService;
use Illuminate\Http\Request;

class FoundBorrowingController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Borrowing $borrowing, FineService $fines): BorrowingResource
    {
        abort_unless($request->user()->can('circulation.manage'), 403);

        $lost = $fines->found($borrowing, $request->user());

        return new BorrowingResource($lost->load(['copy', 'fines.reversal']));
    }
}



