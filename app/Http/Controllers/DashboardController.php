<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $rooms = $request->user()->rooms()->latest()->get();

        return Inertia::render('Dashboard', [
            'rooms' => $rooms,
        ]);
    }
}
