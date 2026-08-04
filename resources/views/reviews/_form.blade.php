@csrf

<div class="space-y-5">
    <div>
        <x-input-label for="rating" value="評価" />
        <select id="rating" name="rating" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
            @for($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected((int) old('rating', $review->rating ?? 5) === $i)>{{ $i }}</option>
            @endfor
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('rating')" />
    </div>

    <div>
        <x-input-label for="comment" value="コメント" />
        <textarea id="comment" name="comment" rows="5" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('comment', $review->comment) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('comment')" />
    </div>

    <x-primary-button>保存</x-primary-button>
</div>
