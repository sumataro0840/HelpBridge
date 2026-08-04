<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">つぶやき</h2>
            <a href="{{ route('tweets.create') }}" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">投稿する</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('tweets.store') }}" enctype="multipart/form-data" class="mb-6 rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                @csrf
                <x-input-label for="image" value="写真" />
                <input id="image" name="image" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
                <x-input-label for="body" value="キャプション" class="mt-4" />
                <textarea id="body" name="body" rows="3" maxlength="280" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" class="mt-2" />
                <div class="mt-4 flex justify-end">
                    <x-primary-button>投稿</x-primary-button>
                </div>
            </form>

            <div class="space-y-4">
                @forelse($tweets as $tweet)
                    <article class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <a href="{{ route('users.show', $tweet->user) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $tweet->user->name }}</a>
                                <div class="mt-1 text-sm text-gray-500">UID: {{ $tweet->user->uid }} ・ {{ $tweet->created_at->diffForHumans() }}</div>
                            </div>

                            @can('update', $tweet)
                                <a href="{{ route('tweets.edit', $tweet) }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">編集</a>
                            @endcan
                        </div>

                        @if($tweet->image_url)
                            <a href="{{ route('tweets.show', $tweet) }}" class="mt-4 block overflow-hidden rounded-md bg-gray-100">
                                <img src="{{ $tweet->image_url }}" alt="" class="aspect-square w-full object-cover">
                            </a>
                        @endif

                        @if($tweet->body)
                            <a href="{{ route('tweets.show', $tweet) }}" class="mt-4 block whitespace-pre-line text-gray-800">{{ $tweet->body }}</a>
                        @endif

                        <div class="mt-5 flex items-center gap-4">
                            <form method="POST" action="{{ route('tweets.like', $tweet) }}">
                                @csrf
                                <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-semibold {{ $tweet->isLikedBy(auth()->user()) ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-white text-gray-700 hover:border-blue-300 hover:text-blue-700' }}">
                                    いいね {{ $tweet->likes_count }}
                                </button>
                            </form>
                            <a href="{{ route('tweets.show', $tweet) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">詳細</a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">つぶやきはまだありません。</div>
                @endforelse
            </div>

            <div class="mt-6">{{ $tweets->links() }}</div>
        </div>
    </div>
</x-app-layout>
