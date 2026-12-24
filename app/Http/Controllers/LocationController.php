<?php

namespace App\Http\Controllers;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
{
    return response()->json(['data' => Location::orderBy('name')->get(['id', 'name'])]);
}

public function store(Request $request)
{
abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);
    $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:locations,name']]);

    return response()->json(['data' => Location::create($data)], 201);
}
}
