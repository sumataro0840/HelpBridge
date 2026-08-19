<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\HelpRequest;
use App\Services\ApplicationService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applications) {}

    public function index(HelpRequest $helpRequest): AnonymousResourceCollection
    {
        $this->authorize('viewApplications', $helpRequest);

        return ApplicationResource::collection($this->applications->forHelpRequest($helpRequest));
    }

    public function store(StoreApplicationRequest $request, HelpRequest $helpRequest): Response
    {
        $application = $this->applications
            ->apply($helpRequest, $request->user(), $request->validated())
            ->load(['helper', 'helpRequest']);

        return (new ApplicationResource($application))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function accept(Application $application): ApplicationResource
    {
        $this->authorize('accept', $application);

        return new ApplicationResource(
            $this->applications->accept($application)->load(['helper', 'helpRequest'])
        );
    }
}
