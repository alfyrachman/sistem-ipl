<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Property::class);

        $properties = auth()->user()->properties()->with('user')->get();

        return view('user.property.index', compact('properties'));
    }

    public function show(Property $property): View
    {
        $this->authorize('view', $property);

        $property = auth()->user()->properties()->findOrFail($property->id);

        return view('user.property.show', compact('property'));
    }
}
