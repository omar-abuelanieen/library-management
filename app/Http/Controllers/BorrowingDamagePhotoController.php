<?php

namespace App\Http\Controllers;

use App\Models\Borrowing;
use Illuminate\Http\Request;

class BorrowingDamagePhotoController extends Controller
{
    public function __invoke(Request $request, Borrowing $borrowing, int $photo)
    {
        $user = $request->user();

        abort_unless($user->can('circulation.manage') || $borrowing->user_id === $user->id, 403);

        $media = $borrowing->media()
            ->where('collection_name', 'damage_photos')
            ->findOrFail($photo);

        return $media->toInlineResponse($request);
    }
}