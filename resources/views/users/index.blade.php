<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.profile_search') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:px-8">
            <div>
                <form method="GET" action="{{ route('profiles.index') }}" class="mb-6 flex gap-2 rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                    <x-text-input name="q" :placeholder="__('ui.profile_search_placeholder')" :value="$query" class="min-w-0 flex-1" />
                    <x-primary-button>{{ __('ui.search') }}</x-primary-button>
                </form>

                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse($users as $profileUser)
                        <a href="{{ route('users.show', $profileUser) }}" class="rounded-md border border-gray-200 bg-white p-5 shadow-sm hover:border-blue-300">
                            <div class="font-semibold text-gray-900">{{ $profileUser->name }}</div>
                            <div class="mt-1 text-sm text-blue-700">UID: {{ $profileUser->uid }}</div>
                            <p class="mt-3 line-clamp-2 text-sm text-gray-600">{{ $profileUser->bio ?: $profileUser->languages }}</p>
                            <div class="mt-4 flex gap-3 text-xs text-gray-500">
                                <span>{{ $profileUser->followers_count }} {{ __('ui.followers') }}</span>
                                <span>{{ $profileUser->following_count }} {{ __('ui.following') }}</span>
                                @if($profileUser->residence_prefecture)
                                    <span>{{ $profileUser->residence_prefecture }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <p class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">{{ __('ui.no_profiles_found') }}</p>
                    @endforelse
                </div>

                <div class="mt-6">{{ $users->links() }}</div>
            </div>

            <aside class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">{{ __('ui.recommended_profiles') }}</h3>
                <div class="mt-4 space-y-3">
                    @forelse($recommendedUsers as $recommendedUser)
                        <a href="{{ route('users.show', $recommendedUser) }}" class="block rounded-md border border-gray-200 p-4 hover:border-blue-300">
                            <div class="font-semibold text-gray-900">{{ $recommendedUser->name }}</div>
                            <div class="mt-1 text-sm text-blue-700">UID: {{ $recommendedUser->uid }}</div>
                            <div class="mt-2 text-xs text-gray-500">{{ $recommendedUser->followers_count }} {{ __('ui.followers') }}</div>
                        </a>
                    @empty
                        <p class="text-sm text-gray-600">{{ __('ui.no_recommended_profiles') }}</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
