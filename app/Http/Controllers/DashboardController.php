<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $myHelpRequests = $user->helpRequests()
            ->with('matchedApplication.helper')
            ->latest()
            ->limit(5)
            ->get();

        $myApplications = $user->applications()
            ->with(['helpRequest.requester'])
            ->latest()
            ->limit(5)
            ->get();

        $latestOpenRequests = HelpRequest::query()
            ->with('requester')
            ->where('status', HelpRequest::STATUS_OPEN)
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('myHelpRequests', 'myApplications', 'latestOpenRequests'));
    }
}
