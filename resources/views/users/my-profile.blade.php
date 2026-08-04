<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.my_profile') }}</h2>
            <a href="{{ route('profile.edit') }}" class="rounded-md border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">編集</a>
        </div>
    </x-slot>

    @include('users.partials.social-profile', [
        'user' => $user,
        'profile' => $profile,
        'messages' => $messages,
        'showEditLink' => true,
    ])
</x-app-layout>
