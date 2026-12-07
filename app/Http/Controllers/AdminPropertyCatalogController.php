<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminPropertyCatalogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-property-catalog');

        return view('admin.catalog.index');
    }
}