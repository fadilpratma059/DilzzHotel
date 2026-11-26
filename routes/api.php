<?php

use App\Http\Controllers\Api\HotelApiController;
use Illuminate\Support\Facades\Route;

Route::get('/hotel', [HotelApiController::class, 'index']);