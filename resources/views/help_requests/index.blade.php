<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.help_requests') }}</h2>
            @can('create', \App\Models\HelpRequest::class)
                <a href="{{ route('help-requests.create') }}" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ __('ui.create_help_request') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    <form method="GET" action="{{ route('help-requests.index') }}" class="mb-6 grid gap-3 rounded-md border border-gray-200 bg-white p-4 sm:grid-cols-4">
                        <x-text-input name="location" :placeholder="__('ui.city_location')" :value="$filters['location'] ?? ''" />
                        <x-text-input name="language" :placeholder="__('ui.request_language')" :value="$filters['language'] ?? ''" />
                        <select name="status" class="rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">{{ __('ui.all_statuses') }}</option>
                            <option value="open" @selected(($filters['status'] ?? '') === 'open')>{{ __('ui.status_open') }}</option>
                            <option value="matched" @selected(($filters['status'] ?? '') === 'matched')>{{ __('ui.status_matched') }}</option>
                            <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>{{ __('ui.status_completed') }}</option>
                            <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>{{ __('ui.status_closed') }}</option>
                        </select>
                        <x-primary-button class="justify-center">{{ __('ui.search') }}</x-primary-button>
                    </form>

                    <div class="grid gap-4">
                        @forelse($helpRequests as $helpRequest)
                            <a href="{{ route('help-requests.show', $helpRequest) }}" class="block rounded-md border border-gray-200 bg-white p-5 shadow-sm hover:border-blue-300">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $helpRequest->title }}</h3>
                                        <p class="mt-2 line-clamp-2 text-sm text-gray-600">{{ $helpRequest->description }}</p>
                                    </div>
                                    <span class="w-fit rounded bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ __('ui.status_'.$helpRequest->status) }}</span>
                                </div>
                                <div class="mt-4 grid gap-2 text-sm text-gray-600 sm:grid-cols-4">
                                    <span>{{ $helpRequest->location }}</span>
                                    <span>{{ $helpRequest->language }}</span>
                                    <span>{{ $helpRequest->preferred_datetime->format('Y/m/d H:i') }}</span>
                                    <span>{{ number_format($helpRequest->reward) }}{{ app()->getLocale() === 'ja' ? '円' : ' JPY' }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">{{ __('ui.no_help_requests') }}</div>
                        @endforelse
                    </div>

                    <div class="mt-6">{{ $helpRequests->links() }}</div>
                </div>

                <aside class="space-y-5">
                    <form method="GET" action="{{ route('help-requests.index') }}" class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-gray-900">{{ __('ui.uid_search') }}</h3>
                        <div class="mt-4 flex gap-2">
                            <x-text-input name="user_uid" placeholder="uid" :value="$uidQuery" class="min-w-0 flex-1" />
                            <x-primary-button>{{ __('ui.search') }}</x-primary-button>
                        </div>
                        @if($uidQuery !== '')
                            <div class="mt-4">
                                @if($searchedUser)
                                    <a href="{{ route('users.show', $searchedUser) }}" class="block rounded-md border border-blue-200 bg-blue-50 p-4">
                                        <div class="font-semibold text-gray-900">{{ $searchedUser->name }}</div>
                                        <div class="mt-1 text-sm text-blue-700">UID: {{ $searchedUser->uid }}</div>
                                        <div class="mt-2 text-sm text-gray-600">{{ $searchedUser->languages ?: __('ui.supported_languages_not_set') }}</div>
                                    </a>
                                @else
                                    <p class="text-sm text-gray-600">{{ __('ui.no_user_found') }}</p>
                                @endif
                            </div>
                        @endif
                    </form>

                    <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-gray-900">{{ __('ui.recommended_profiles') }}</h3>
                        <div class="mt-4 space-y-3">
                            @forelse($recommendedUsers as $recommendedUser)
                                <a href="{{ route('users.show', $recommendedUser) }}" class="block rounded-md border border-gray-200 p-4 hover:border-blue-300">
                                    <div class="font-semibold text-gray-900">{{ $recommendedUser->name }}</div>
                                    <div class="mt-1 text-sm text-blue-700">UID: {{ $recommendedUser->uid }}</div>
                                    <div class="mt-2 line-clamp-2 text-sm text-gray-600">{{ $recommendedUser->bio ?: $recommendedUser->languages }}</div>
                                </a>
                            @empty
                                <p class="text-sm text-gray-600">{{ __('ui.no_recommended_profiles') }}</p>
                            @endforelse
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
