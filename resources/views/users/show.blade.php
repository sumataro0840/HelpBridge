<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.public_profile') }}</h2>
    </x-slot>

    @include('users.partials.social-profile', [
        'user' => $user,
        'profile' => $profile,
        'messages' => $messages,
        'showEditLink' => false,
    ])
</x-app-layout>
