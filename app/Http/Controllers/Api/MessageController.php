<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Message\StoreMessageRequest;
use App\Http\Requests\Message\UpdateMessageRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\HelpRequestResource;
use App\Http\Resources\MessageResource;
use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class MessageController extends Controller
{
    public function __construct(private readonly MessageService $messages) {}

    public function index(HelpRequest $helpRequest): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Message::class, $helpRequest]);

        return MessageResource::collection($this->messages->forHelpRequest($helpRequest));
    }

    public function store(StoreMessageRequest $request, HelpRequest $helpRequest): Response
    {
        $message = $this->messages
            ->create($helpRequest, $request->user(), $request->validated())
            ->load('sender');

        return (new MessageResource($message))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function applicationIndex(Request $request, Application $application): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Message::class, $application]);

        $application->load(['helpRequest.requester', 'helper']);

        return MessageResource::collection($this->messages->forApplication($application))->additional([
            'application' => (new ApplicationResource($application))->resolve($request),
            'help_request' => (new HelpRequestResource($application->helpRequest))->resolve($request),
        ]);
    }

    public function applicationStore(StoreMessageRequest $request, Application $application): Response
    {
        $message = $this->messages
            ->createForApplication($application, $request->user(), $request->validated())
            ->load('sender');

        return (new MessageResource($message))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateMessageRequest $request, Message $message): MessageResource
    {
        return new MessageResource(
            $this->messages->update($message, $request->validated())->load('sender')
        );
    }

    public function destroy(Message $message): Response
    {
        $this->authorize('delete', $message);
        $this->messages->delete($message);

        return response()->noContent();
    }
}
