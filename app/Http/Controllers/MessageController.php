<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\StoreMessageRequest;
use App\Http\Requests\Message\UpdateMessageRequest;
use App\Models\Application;
use App\Models\HelpRequest;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    public function __construct(private readonly MessageService $messages)
    {
    }

    public function index(HelpRequest $helpRequest): View
    {
        $this->authorize('viewAny', [Message::class, $helpRequest]);

        $messages = $this->messages->forHelpRequest($helpRequest);

        return view('messages.index', compact('helpRequest', 'messages'));
    }

    public function store(StoreMessageRequest $request, HelpRequest $helpRequest): RedirectResponse
    {
        $this->messages->create($helpRequest, $request->user(), $request->validated());

        return redirect()->route('help-requests.show', $helpRequest)
            ->withFragment('messages')
            ->with('status', 'メッセージを送信しました。');
    }

    public function applicationIndex(Application $application): View
    {
        $this->authorize('viewAny', [Message::class, $application]);

        $application->load(['helpRequest.requester', 'helper']);
        $messages = $this->messages->forApplication($application);

        return view('messages.index', [
            'application' => $application,
            'helpRequest' => $application->helpRequest,
            'messages' => $messages,
            'storeRoute' => route('application-messages.store', $application),
        ]);
    }

    public function applicationStore(StoreMessageRequest $request, Application $application): RedirectResponse
    {
        $this->messages->createForApplication($application, $request->user(), $request->validated());

        return redirect()->route('application-messages.index', $application)->with('status', 'メッセージを送信しました。');
    }

    public function edit(Message $message): View
    {
        $this->authorize('update', $message);

        return view('messages.edit', compact('message'));
    }

    public function update(UpdateMessageRequest $request, Message $message): RedirectResponse
    {
        $this->messages->update($message, $request->validated());

        return redirect()->to($this->redirectPath($message))->with('status', 'メッセージを更新しました。');
    }

    public function destroy(Message $message): RedirectResponse
    {
        $this->authorize('delete', $message);

        $redirectPath = $this->redirectPath($message);
        $this->messages->delete($message);

        return redirect()->to($redirectPath)->with('status', 'メッセージを削除しました。');
    }

    private function redirectPath(Message $message): string
    {
        return $message->application_id
            ? route('application-messages.index', $message->application)
            : route('help-requests.show', $message->helpRequest).'#messages';
    }
}
