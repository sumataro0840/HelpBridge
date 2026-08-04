@csrf

<div class="space-y-5">
    <div>
        <x-input-label for="title" :value="__('ui.title')" />
        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $helpRequest->title)" required />
        <x-input-error class="mt-2" :messages="$errors->get('title')" />
    </div>

    <div>
        <x-input-label for="description" :value="__('ui.description')" />
        <textarea id="description" name="description" rows="6" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('description', $helpRequest->description) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="location" :value="__('ui.city_location')" />
            <x-text-input id="location" name="location" class="mt-1 block w-full" :value="old('location', $helpRequest->location)" :placeholder="__('ui.city_location_placeholder')" required />
            <p class="mt-1 text-xs text-gray-500">{{ __('ui.specific_location_private_note') }}</p>
            <x-input-error class="mt-2" :messages="$errors->get('location')" />
        </div>

        <div>
            <x-input-label for="preferred_datetime" :value="__('ui.preferred_datetime')" />
            <x-text-input id="preferred_datetime" name="preferred_datetime" type="datetime-local" class="mt-1 block w-full" :value="old('preferred_datetime', optional($helpRequest->preferred_datetime)->format('Y-m-d\\TH:i'))" required />
            <x-input-error class="mt-2" :messages="$errors->get('preferred_datetime')" />
        </div>

        <div>
            <x-input-label for="reward" :value="__('ui.reward')" />
            <x-text-input id="reward" name="reward" type="number" min="0" class="mt-1 block w-full" :value="old('reward', $helpRequest->reward ?? 0)" required />
            <x-input-error class="mt-2" :messages="$errors->get('reward')" />
        </div>

        <div>
            <x-input-label for="language" :value="__('ui.request_language')" />
            <x-text-input id="language" name="language" class="mt-1 block w-full" :value="old('language', $helpRequest->language)" required />
            <x-input-error class="mt-2" :messages="$errors->get('language')" />
        </div>
    </div>

    @if($helpRequest->exists)
        <div>
            <x-input-label for="status" :value="__('ui.status')" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="open" @selected(old('status', $helpRequest->status) === 'open')>{{ __('ui.status_open') }}</option>
                <option value="closed" @selected(old('status', $helpRequest->status) === 'closed')>{{ __('ui.status_closed') }}</option>
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('status')" />
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <x-primary-button>{{ __('ui.save') }}</x-primary-button>
        <a href="{{ route('help-requests.index') }}" class="text-sm font-medium text-gray-600 hover:text-blue-700">{{ __('ui.back_to_list') }}</a>
    </div>
</div>
