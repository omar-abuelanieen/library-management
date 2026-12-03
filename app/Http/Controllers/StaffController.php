<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StaffController extends Controller
{
    public function __construct(private StaffService $staff) {}

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $role = Role::from($request->validated('role'));

        Gate::authorize('create', [User::class, $role]);

        $user = $this->staff->create($request->safe()->except('role'), $role);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function destroy(User $staff): Response
    {
        Gate::authorize('delete', $staff);

        $this->staff->delete($staff);

        return response()->noContent();
    }
}
