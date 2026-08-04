<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">つぶやき詳細</h2>
            <a href="{{ route('tweets.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">一覧へ戻る</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
            @endif

            <article class="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                <div>
                    <a href="{{ route('users.show', $tweet->user) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $tweet->user->name }}</a>
                    <div class="mt-1 text-sm text-gray-500">UID: {{ $tweet->user->uid }} ・ {{ $tweet->created_at->format('Y/m/d H:i') }}</div>
                </div>

                @if($tweet->image_url)
                    <img src="{{ $tweet->image_url }}" alt="" class="mt-5 aspect-square w-full rounded-md bg-gray-100 object-cover">
                @endif

                @if($tweet->body)
                    <p class="mt-5 whitespace-pre-line text-gray-800">{{ $tweet->body }}</p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route('tweets.like', $tweet) }}">
                        @csrf
                        <button type="submit" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 hover:border-blue-300 hover:text-blue-700">
                            いいね {{ $tweet->likes_count }}
                        </button>
                    </form>

                    @can('update', $tweet)
                        <a href="{{ route('tweets.edit', $tweet) }}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 hover:border-blue-300 hover:text-blue-700">編集</a>
                    @endcan

                    @can('delete', $tweet)
                        <form method="POST" action="{{ route('tweets.destroy', $tweet) }}" onsubmit="return confirm('このつぶやきを削除しますか？');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 hover:border-blue-300 hover:text-blue-700">削除</button>
                        </form>
                    @endcan
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
