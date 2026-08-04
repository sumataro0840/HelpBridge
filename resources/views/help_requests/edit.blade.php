<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.edit_help_request') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('help-requests.update', $helpRequest) }}" class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                @method('PUT')
                @include('help_requests._form')
            </form>
        </div>
    </div>
</x-app-layout>
