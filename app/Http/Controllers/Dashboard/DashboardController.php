<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $company = $request->user()->company;

        return view('dashboard.index', [
            'company' => $company,
            'jobs' => $company->jobs()->withCount('applications')->latest()->get(),
            'payments' => $company->payments()->with('job')->latest()->limit(10)->get(),
        ]);
    }
}
