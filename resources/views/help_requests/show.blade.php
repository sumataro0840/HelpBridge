<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $helpRequest->title }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="lg:col-span-2">
                @if(session('status'))
                    <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
                @endif

                <div class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ __('ui.status_'.$helpRequest->status) }}</span>
                        <span class="rounded bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $helpRequest->language }}</span>
                    </div>
                    <p class="mt-5 whitespace-pre-line text-gray-800">{{ $helpRequest->description }}</p>
                    <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="font-semibold text-gray-700">{{ __('ui.city_location') }}</dt><dd class="mt-1 text-gray-600">{{ $helpRequest->location }}</dd></div>
                        <div><dt class="font-semibold text-gray-700">{{ __('ui.preferred_datetime') }}</dt><dd class="mt-1 text-gray-600">{{ $helpRequest->preferred_datetime->format('Y/m/d H:i') }}</dd></div>
                        <div><dt class="font-semibold text-gray-700">{{ __('ui.reward') }}</dt><dd class="mt-1 text-gray-600">{{ number_format($helpRequest->reward) }}{{ app()->getLocale() === 'ja' ? '円' : ' JPY' }}</dd></div>
                        <div><dt class="font-semibold text-gray-700">{{ __('ui.requester') }}</dt><dd class="mt-1 text-gray-600">{{ $helpRequest->requester->name }}</dd></div>
                    </dl>
                    <p class="mt-5 rounded-md bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ __('ui.location_privacy_note') }}</p>
                </div>

                <section id="messages" class="mt-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('ui.messages') }}</h3>
                        <span class="text-sm text-gray-500">{{ $messages->total() }}{{ __('ui.count_suffix') }}</span>
                    </div>

                    <div class="mt-5 space-y-4">
                        @forelse($messages as $message)
                            <div class="border-b border-gray-100 pb-4 last:border-b-0 last:pb-0">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span class="font-semibold text-gray-800">{{ $message->sender->name }}</span>
                                    <span class="text-gray-500">{{ $message->created_at->format('Y/m/d H:i') }}</span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-gray-700">{{ $message->body }}</p>
                                @can('update', $message)
                                    <div class="mt-2 flex gap-3 text-sm">
                                        <a href="{{ route('messages.edit', $message) }}" class="font-medium text-blue-700">{{ __('ui.edit') }}</a>
                                        <form method="POST" action="{{ route('messages.destroy', $message) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="font-medium text-gray-600 hover:text-blue-700">{{ __('ui.delete') }}</button>
                                        </form>
                                    </div>
                                @endcan
                            </div>
                        @empty
                            <p class="rounded-md border border-gray-200 bg-gray-50 p-4 text-center text-sm text-gray-600">{{ __('ui.no_messages') }}</p>
                        @endforelse
                    </div>

                    <div class="mt-5">{{ $messages->fragment('messages')->links() }}</div>

                    @can('create', [\App\Models\Message::class, $helpRequest])
                        <form method="POST" action="{{ route('messages.store', $helpRequest) }}" class="mt-6">
                            @csrf
                            <x-input-label for="body" :value="__('ui.body')" />
                            <textarea id="body" name="body" rows="4" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('body') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('body')" />
                            <x-primary-button class="mt-4">{{ __('ui.send') }}</x-primary-button>
                        </form>
                    @endcan
                </section>
            </div>

            <aside class="space-y-4">
                @php
                    $myApplication = auth()->user()?->applications()
                        ->where('help_request_id', $helpRequest->id)
                        ->first();
                @endphp

                @can('apply', $helpRequest)
                    <form method="POST" action="{{ route('applications.store', $helpRequest) }}" class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        @csrf
                        <x-input-label for="comment" :value="__('ui.application_comment')" />
                        <textarea id="comment" name="comment" rows="4" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('comment') }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('comment')" />
                        <x-primary-button class="mt-4 w-full justify-center">{{ __('ui.apply') }}</x-primary-button>
                    </form>
                @endcan

                @if($myApplication)
                    <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="text-sm font-semibold text-gray-900">{{ __('ui.applied') }}</div>
                        <p class="mt-2 text-sm text-gray-600">{{ __('ui.private_chat_available') }}</p>
                        <a href="{{ route('application-messages.index', $myApplication) }}" class="mt-4 block rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">{{ __('ui.open_chat') }}</a>
                    </div>
                @endif

                <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="grid gap-3">
                        @can('update', $helpRequest)
                            <a href="{{ route('help-requests.edit', $helpRequest) }}" class="rounded-md border border-gray-300 px-4 py-2 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">{{ __('ui.edit') }}</a>
                        @endcan
                        @can('viewApplications', $helpRequest)
                            <a href="{{ route('applications.index', $helpRequest) }}" class="rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">{{ __('ui.applications') }}</a>
                        @endcan
                        @can('complete', $helpRequest)
                            <form method="POST" action="{{ route('help-requests.complete', $helpRequest) }}">
                                @csrf
                                @method('PATCH')
                                <x-primary-button class="w-full justify-center">{{ __('ui.complete') }}</x-primary-button>
                            </form>
                        @endcan
                        @can('create', [\App\Models\Review::class, $helpRequest])
                            <a href="{{ route('reviews.create', $helpRequest) }}" class="rounded-md border border-blue-200 px-4 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">{{ __('ui.write_review') }}</a>
                        @endcan
                    </div>
                </div>

                @if($helpRequest->matchedApplication)
                    <div class="rounded-md border border-gray-200 bg-white p-5 text-sm text-gray-700 shadow-sm">
                        {{ __('ui.accepted_helper') }}: {{ $helpRequest->matchedApplication->helper->name }}
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>
