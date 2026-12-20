<?php
namespace App\Http\Controllers;

use App\Http\Requests\Reservation\ListReservationsRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\Title;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $reservations) {}

    // العضو بيشوف حجوزاته بس. الموظف بيشوف الكل (وبيفلتر بالحالة أو العضو)
    public function index(ListReservationsRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $staff = $user->can('circulation.manage');

        $reservations = Reservation::query()
            ->with('copy.title.translations')   // eager loading: عدد الـ queries ثابت
            ->when(! $staff, fn ($query) => $query->where('user_id', $user->id))
            ->when($staff && $request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->validated('status')))
            ->orderBy('id')
            ->paginate($request->perPage());

        return ReservationResource::collection($reservations);
    }

    public function store(Request $request, Title $title): JsonResponse
    {
        Gate::authorize('create', Reservation::class);

        // العضو بيحجز لنفسه (المنفّذ والعضو نفس الشخص)
        $reservation = $this->reservations->reserve($request->user(), $title, $request->user());

        return (new ReservationResource($reservation))->response()->setStatusCode(201);
    }

    // POST مش DELETE: الحجز بيفضل كسجل بحالة cancelled
    public function cancel(Request $request, Reservation $reservation): ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        return new ReservationResource($this->reservations->cancel($reservation, $request->user()));
    }
}