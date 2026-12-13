<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the placeholder admin dashboard page.
     */
    public function index(): Response
    {
        return Inertia::render('admin/dashboard');
    }
}
