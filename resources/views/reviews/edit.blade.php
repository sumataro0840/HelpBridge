<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">レビュー編集</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('reviews.update', $review) }}" class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                @method('PUT')
                @include('reviews._form')
            </form>
        </div>
    </div>
</x-app-layout>
