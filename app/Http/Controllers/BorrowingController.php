<?php

namespace App\Http\Controllers;

use App\Http\Resources\BorrowingResource;
use Illuminate\Http\Request;

class BorrowingController extends Controller
{
    public function index(Request $request)
    {
        return BorrowingResource::collection(
            $request->user()->borrowings()->with(['copy', 'fines.reversal'])->latest()->paginate(15)
        );
    }
}