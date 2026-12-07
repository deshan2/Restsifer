<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminSupportManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-support-tickets');

        return view('admin.support.index');
    }
}