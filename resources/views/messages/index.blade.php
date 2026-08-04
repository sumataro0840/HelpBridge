<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('ui.messages') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
            @endif

            <div class="mb-5 rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <a href="{{ route('help-requests.show', $helpRequest) }}" class="font-semibold text-blue-700">{{ $helpRequest->title }}</a>
                @isset($application)
                    <div class="mt-2 text-sm text-gray-600">
                        {{ $application->helpRequest->requester->name }} と {{ $application->helper->name }} の個別チャット
                    </div>
                    <p class="mt-3 rounded-md bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ __('ui.private_place_note') }}</p>
                @endisset
            </div>

            <div class="space-y-3">
                @forelse($messages as $message)
                    <div class="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-semibold text-gray-800">{{ $message->sender->name }}</span>
                            <span class="text-gray-500">{{ $message->created_at->format('Y/m/d H:i') }}</span>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-gray-700">{{ $message->body }}</p>
                        @can('update', $message)
                            <div class="mt-3 flex gap-3 text-sm">
                                <a href="{{ route('messages.edit', $message) }}" class="font-medium text-blue-700">編集</a>
                                <form method="POST" action="{{ route('messages.destroy', $message) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-medium text-gray-600 hover:text-blue-700">削除</button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @empty
                    <div class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">{{ __('ui.no_messages') }}</div>
                @endforelse
            </div>

            <div class="mt-6">{{ $messages->links() }}</div>

            <form method="POST" action="{{ $storeRoute ?? route('messages.store', $helpRequest) }}" class="mt-6 rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                @csrf
                <x-input-label for="body" :value="__('ui.body')" />
                <textarea id="body" name="body" rows="4" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('body') }}</textarea>
                <x-input-error class="mt-2" :messages="$errors->get('body')" />
                <x-primary-button class="mt-4">{{ __('ui.send') }}</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
