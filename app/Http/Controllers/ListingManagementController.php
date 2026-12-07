<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('moderate-listings');

        return view('admin.listings.index');
    }
}