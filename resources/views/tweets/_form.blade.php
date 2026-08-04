@csrf

<div>
    <x-input-label for="image" value="写真" />
    <input id="image" name="image" type="file" accept="image/*" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
    <x-input-error :messages="$errors->get('image')" class="mt-2" />
    @if($tweet->image_url)
        <img src="{{ $tweet->image_url }}" alt="" class="mt-3 aspect-square w-full rounded-md object-cover">
    @endif
</div>

<div>
    <x-input-label for="body" value="キャプション" />
    <textarea id="body" name="body" rows="5" maxlength="280" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('body', $tweet->body) }}</textarea>
    <x-input-error :messages="$errors->get('body')" class="mt-2" />
    <p class="mt-2 text-sm text-gray-500">280文字以内</p>
</div>

<div class="flex items-center gap-3">
    <x-primary-button>{{ $buttonText }}</x-primary-button>
    <a href="{{ route('tweets.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">戻る</a>
</div>
