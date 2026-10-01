<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Amenity;

class MetaController extends Controller
{
    public function amenities()
    {
        return response()->json(['data' => Amenity::orderBy('name')->get(['id', 'name', 'slug'])]);
    }

    public function schools()
    {
        return response()->json(['data' => config('davao.schools')]);
    }
}
