<?php
namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Requests\Locale\UpdateLocaleRequest;
use App\Http\Resources\UserResource;
use App\Services\LocaleService;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __construct(private LocaleService $locales) {}

    public function update(UpdateLocaleRequest $request): UserResource
    {
        $user = $this->locales->set($request->user(), Locale::from($request->validated('locale')));

        return new UserResource($user);
    }

    public function destroy(Request $request): UserResource
    {
        return new UserResource($this->locales->clear($request->user()));
    }
}
