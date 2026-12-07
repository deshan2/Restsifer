<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminReportManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('view-admin-reports');

        return view('admin.reports.index');
    }
}