<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use Illuminate\Support\Facades\Cache;

class MetaController extends Controller
{
    public function amenities()
    {
        return response()->json(['data' => Cache::remember('amenities', 3600, fn () => Amenity::orderBy('name')->get(['id', 'name', 'slug']))]);
    }

    public function schools()
    {
        return response()->json(['data' => config('davao.schools')]);
    }
}
