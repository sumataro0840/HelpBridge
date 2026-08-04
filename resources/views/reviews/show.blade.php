<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">レビュー</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                <div class="text-sm text-gray-600">{{ $review->reviewer->name }} から {{ $review->reviewee->name }} へ</div>
                <div class="mt-3 text-2xl font-semibold text-blue-700">{{ $review->rating }} / 5</div>
                <p class="mt-4 whitespace-pre-line text-gray-700">{{ $review->comment }}</p>
                @can('update', $review)
                    <a href="{{ route('reviews.edit', $review) }}" class="mt-5 inline-block rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">編集</a>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
