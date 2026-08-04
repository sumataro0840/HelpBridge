<?php

namespace App\Http\Controllers;

use App\Http\Requests\HelpRequest\StoreHelpRequestRequest;
use App\Http\Requests\HelpRequest\UpdateHelpRequestRequest;
use App\Models\HelpRequest;
use App\Models\User;
use App\Services\HelpRequestService;
use App\Services\MessageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HelpRequestController extends Controller
{
    public function __construct(
        private readonly HelpRequestService $helpRequests,
        private readonly MessageService $messages,
    )
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', HelpRequest::class);

        $filters = $request->only(['location', 'language', 'status']);
        $helpRequests = $this->helpRequests->paginate($filters);
        $uidQuery = $request->string('user_uid')->trim()->toString();
        $searchedUser = $uidQuery !== ''
            ? User::query()->where('uid', $uidQuery)->whereKeyNot($request->user()->id)->first()
            : null;
        $recommendedUsers = User::query()
            ->whereKeyNot($request->user()->id)
            ->whereNotNull('uid')
            ->latest()
            ->limit(5)
            ->get();

        return view('help_requests.index', compact('helpRequests', 'filters', 'uidQuery', 'searchedUser', 'recommendedUsers'));
    }

    public function create(): View
    {
        $this->authorize('create', HelpRequest::class);

        return view('help_requests.create', ['helpRequest' => new HelpRequest()]);
    }

    public function store(StoreHelpRequestRequest $request): RedirectResponse
    {
        $helpRequest = $this->helpRequests->create($request->user(), $request->validated());

        return redirect()->route('help-requests.show', $helpRequest)->with('status', '依頼を作成しました。');
    }

    public function show(HelpRequest $helpRequest): View
    {
        $this->authorize('view', $helpRequest);

        $helpRequest->load(['requester', 'matchedApplication.helper', 'reviews.reviewer', 'reviews.reviewee']);
        $messages = $this->messages->forHelpRequest($helpRequest);

        return view('help_requests.show', compact('helpRequest', 'messages'));
    }

    public function edit(HelpRequest $helpRequest): View
    {
        $this->authorize('update', $helpRequest);

        return view('help_requests.edit', compact('helpRequest'));
    }

    public function update(UpdateHelpRequestRequest $request, HelpRequest $helpRequest): RedirectResponse
    {
        $this->helpRequests->update($helpRequest, $request->validated());

        return redirect()->route('help-requests.show', $helpRequest)->with('status', '依頼を更新しました。');
    }

    public function destroy(HelpRequest $helpRequest): RedirectResponse
    {
        $this->authorize('delete', $helpRequest);

        $this->helpRequests->delete($helpRequest);

        return redirect()->route('help-requests.index')->with('status', '依頼を削除しました。');
    }

    public function complete(HelpRequest $helpRequest): RedirectResponse
    {
        $this->authorize('complete', $helpRequest);

        $this->helpRequests->complete($helpRequest);

        return redirect()->route('help-requests.show', $helpRequest)->with('status', '依頼を完了にしました。');
    }
}
