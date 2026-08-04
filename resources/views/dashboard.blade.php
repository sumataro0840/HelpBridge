<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.dashboard') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">{{ __('ui.my_help_requests') }}</h3>
                <div class="mt-4 space-y-3">
                    @forelse($myHelpRequests as $helpRequest)
                        <a href="{{ route('help-requests.show', $helpRequest) }}" class="block text-sm font-medium text-blue-700">{{ $helpRequest->title }}</a>
                    @empty
                        <p class="text-sm text-gray-600">{{ __('ui.no_my_help_requests') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">{{ __('ui.my_applications') }}</h3>
                <div class="mt-4 space-y-3">
                    @forelse($myApplications as $application)
                        <a href="{{ route('help-requests.show', $application->helpRequest) }}" class="block text-sm font-medium text-blue-700">{{ $application->helpRequest->title }}</a>
                    @empty
                        <p class="text-sm text-gray-600">{{ __('ui.no_my_applications') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">{{ __('ui.latest_open_requests') }}</h3>
                <div class="mt-4 space-y-3">
                    @forelse($latestOpenRequests as $helpRequest)
                        <a href="{{ route('help-requests.show', $helpRequest) }}" class="block text-sm font-medium text-blue-700">{{ $helpRequest->title }}</a>
                    @empty
                        <p class="text-sm text-gray-600">{{ __('ui.no_open_requests') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
