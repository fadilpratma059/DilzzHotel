<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hotel;

class HotelApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'total_hotel' => Hotel::count(),
            'data' => Hotel::with('kamar')->latest()->get(),
        ]);
    }
}