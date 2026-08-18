<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HelpRequest\StoreHelpRequestRequest;
use App\Http\Requests\HelpRequest\UpdateHelpRequestRequest;
use App\Http\Resources\HelpRequestResource;
use App\Models\HelpRequest;
use App\Services\HelpRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class HelpRequestController extends Controller
{
    public function __construct(private readonly HelpRequestService $helpRequests) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', HelpRequest::class);

        return HelpRequestResource::collection(
            $this->helpRequests->paginate($request->only(['location', 'language', 'status']))
        );
    }

    public function store(StoreHelpRequestRequest $request): Response
    {
        $helpRequest = $this->helpRequests
            ->create($request->user(), $request->validated())
            ->load('requester');

        return (new HelpRequestResource($helpRequest))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, HelpRequest $helpRequest): HelpRequestResource
    {
        $this->authorize('view', $helpRequest);

        return new HelpRequestResource(
            $this->loadDetails($helpRequest, $request)
        );
    }

    public function update(UpdateHelpRequestRequest $request, HelpRequest $helpRequest): HelpRequestResource
    {
        return new HelpRequestResource(
            $this->helpRequests->update($helpRequest, $request->validated())->load('requester')
        );
    }

    public function destroy(HelpRequest $helpRequest): Response
    {
        $this->authorize('delete', $helpRequest);

        $this->helpRequests->delete($helpRequest);

        return response()->noContent();
    }

    public function complete(Request $request, HelpRequest $helpRequest): HelpRequestResource
    {
        $this->authorize('complete', $helpRequest);

        return new HelpRequestResource(
            $this->loadDetails($this->helpRequests->complete($helpRequest), $request)
        );
    }

    private function loadDetails(HelpRequest $helpRequest, Request $request): HelpRequest
    {
        return $helpRequest->load([
            'requester',
            'matchedApplication.helper',
            'reviews.reviewer',
            'reviews.reviewee',
            'applications' => fn ($query) => $query
                ->where('helper_id', $request->user()->id)
                ->with(['helper', 'helpRequest']),
        ]);
    }
}
