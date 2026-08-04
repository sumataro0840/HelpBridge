<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('ui.profile_information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('ui.profile_description') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('ui.name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="uid" value="UID" />
            <x-text-input id="uid" name="uid" type="text" class="mt-1 block w-full" :value="old('uid', $user->uid)" required />
            <p class="mt-1 text-xs text-gray-500">{{ __('ui.uid_help') }}</p>
            <x-input-error class="mt-2" :messages="$errors->get('uid')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('ui.email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="preferred_locale" :value="__('ui.preferred_locale')" />
            <select id="preferred_locale" name="preferred_locale" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                @foreach(\App\Support\Locale::OPTIONS as $locale => $label)
                    <option value="{{ $locale }}" @selected(old('preferred_locale', $user->preferred_locale) === $locale)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('preferred_locale')" />
        </div>

        <div>
            <x-input-label for="residence_prefecture" :value="__('ui.residence_prefecture')" />
            <select id="residence_prefecture" name="residence_prefecture" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">{{ __('ui.select_prefecture') }}</option>
                @foreach(\App\Support\Prefecture::OPTIONS as $prefecture)
                    <option value="{{ $prefecture }}" @selected(old('residence_prefecture', $user->residence_prefecture) === $prefecture)>{{ $prefecture }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('residence_prefecture')" />
        </div>

        <div>
            <x-input-label :value="__('ui.supported_languages')" />
            @php
                $selectedLanguages = old('languages', $user->languageList());
            @endphp
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach(\App\Models\User::LANGUAGE_OPTIONS as $language)
                    <label class="flex items-center gap-2 rounded-md border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700">
                        <input
                            type="checkbox"
                            name="languages[]"
                            value="{{ $language }}"
                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                            @checked(in_array($language, $selectedLanguages, true))
                        >
                        <span>{{ $language }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('languages')" />
            <x-input-error class="mt-2" :messages="$errors->get('languages.*')" />
        </div>

        <div>
            <x-input-label for="bio" :value="__('ui.bio')" />
            <textarea id="bio" name="bio" rows="4" class="mt-1 block w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('bio', $user->bio) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div>
            <x-input-label :value="__('ui.social_links')" />
            @php
                $socialLinks = old('social_links', $user->social_links ?? []);
            @endphp
            <div class="mt-2 grid gap-3">
                @foreach(['x' => 'X', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn'] as $key => $label)
                    <div>
                        <x-input-label :for="'social_links_'.$key" :value="$label" />
                        <x-text-input :id="'social_links_'.$key" name="social_links[{{ $key }}]" type="url" class="mt-1 block w-full" :value="$socialLinks[$key] ?? ''" placeholder="https://example.com/{{ $key }}" />
                        <x-input-error class="mt-2" :messages="$errors->get('social_links.'.$key)" />
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('ui.save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('ui.saved') }}</p>
            @endif
        </div>
    </form>
</section>
