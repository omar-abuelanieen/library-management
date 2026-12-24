<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLibrarySettingsRequest;
use App\Http\Resources\LibrarySettingsResource;
use App\Settings\CirculationSettings;

class LibrarySettingsController extends Controller
{
    public function update(UpdateLibrarySettingsRequest $request, CirculationSettings $settings): LibrarySettingsResource
    {
abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);
        $settings->fill($request->validated())->save();

        return new LibrarySettingsResource($settings);
    }
}