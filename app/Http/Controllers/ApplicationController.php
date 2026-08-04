<?php

namespace App\Http\Controllers;

use App\Http\Requests\Application\StoreApplicationRequest;
use App\Models\Application;
use App\Models\HelpRequest;
use App\Services\ApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applications)
    {
    }

    public function index(HelpRequest $helpRequest): View
    {
        $this->authorize('viewApplications', $helpRequest);

        $applications = $this->applications->forHelpRequest($helpRequest);

        return view('applications.index', compact('helpRequest', 'applications'));
    }

    public function store(StoreApplicationRequest $request, HelpRequest $helpRequest): RedirectResponse
    {
        $application = $this->applications->apply($helpRequest, $request->user(), $request->validated());

        return redirect()->route('application-messages.index', $application)->with('status', '応募しました。依頼者とチャットできます。');
    }

    public function accept(Application $application): RedirectResponse
    {
        $this->authorize('accept', $application);

        $this->applications->accept($application);

        return redirect()->route('applications.index', $application->helpRequest)->with('status', '応募者を採用しました。');
    }
}
