<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // TODO: fetch the authenticated user's rooms

        return Inertia::render('Dashboard', [
            'rooms' => [],
        ]);
    }
}
