<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">メッセージ編集</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('messages.update', $message) }}" class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                <x-input-label for="body" value="本文" />
                <textarea id="body" name="body" rows="6" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('body', $message->body) }}</textarea>
                <x-input-error class="mt-2" :messages="$errors->get('body')" />
                <x-primary-button class="mt-4">保存</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
