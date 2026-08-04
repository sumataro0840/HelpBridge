<div class="py-8">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        @if(session('status'))
            <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
        @endif
        <x-input-error :messages="$errors->get('follow')" class="mb-4" />

        <section class="rounded-md border border-gray-200 bg-white shadow-sm">
            <div class="h-28 rounded-t-md bg-blue-600"></div>
            <div class="px-5 pb-5">
                <div class="-mt-10 flex h-20 w-20 items-center justify-center rounded-full border-4 border-white bg-gray-100 text-2xl font-bold text-gray-700">
                    {{ mb_substr($user->name, 0, 1) }}
                </div>

                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-2xl font-semibold text-gray-900">{{ $user->name }}</h3>
                        <p class="text-sm text-blue-700">UID: {{ $user->uid }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if($showEditLink)
                            <a href="{{ route('profile.edit') }}" class="rounded-md border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">編集</a>
                        @elseif(! $profile['is_self'])
                            <form method="POST" action="{{ route('users.follow', $user) }}">
                                @csrf
                                <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                    {{ $profile['is_following'] ? __('ui.following_state') : __('ui.follow') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <p class="mt-4 whitespace-pre-line text-gray-700">{{ $user->bio ?: __('ui.no_bio') }}</p>

                <div class="mt-5 flex flex-wrap gap-4 text-sm text-gray-700">
                    <span>{{ __('ui.public_messages') }} <strong class="text-gray-900">{{ $profile['public_messages_count'] }}</strong></span>
                    <span><strong class="text-gray-900">{{ $profile['following_count'] }}</strong> {{ __('ui.following') }}</span>
                    <span><strong class="text-gray-900">{{ $profile['followers_count'] }}</strong> {{ __('ui.followers') }}</span>
                    <span>{{ __('ui.completed_count') }} <strong class="text-gray-900">{{ $profile['completed_count'] }}{{ __('ui.count_suffix') }}</strong></span>
                    <span>{{ __('ui.average_rating') }} <strong class="text-gray-900">{{ $profile['average_rating'] ?? '-' }}</strong></span>
                    @if($profile['residence_prefecture'])
                        <span>{{ __('ui.residence_prefecture') }} <strong class="text-gray-900">{{ $profile['residence_prefecture'] }}</strong></span>
                    @endif
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="font-semibold text-gray-700">{{ __('ui.supported_languages') }}</dt>
                        <dd class="mt-1 text-gray-600">{{ $profile['supported_languages_text'] ?: __('ui.not_set') }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-700">{{ __('ui.review_count') }}</dt>
                        <dd class="mt-1 text-gray-600">{{ $profile['review_count'] }}{{ __('ui.count_suffix') }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-700">{{ __('ui.joined_at') }}</dt>
                        <dd class="mt-1 text-gray-600">{{ $user->created_at->format('Y/m/d') }}</dd>
                    </div>
                </dl>

                <div class="mt-6">
                    <h4 class="font-semibold text-gray-900">{{ __('ui.social_links') }}</h4>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @forelse($profile['social_links'] as $socialLink)
                            <a href="{{ $socialLink['url'] }}" rel="noopener noreferrer" target="_blank" class="rounded-md border border-blue-200 px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">{{ $socialLink['label'] }}</a>
                        @empty
                            <p class="text-sm text-gray-600">{{ __('ui.not_set') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-6">
            <h3 class="mb-3 text-lg font-semibold text-gray-900">{{ __('ui.public_messages') }}</h3>
            <div class="space-y-3">
                @forelse($messages as $message)
                    <article class="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                        <a href="{{ route('help-requests.show', $message->helpRequest) }}#messages" class="text-sm font-semibold text-blue-700">{{ $message->helpRequest->title }}</a>
                        <p class="mt-2 whitespace-pre-line text-gray-700">{{ $message->body }}</p>
                        <p class="mt-2 text-sm text-gray-500">{{ $message->created_at->format('Y/m/d H:i') }}</p>
                    </article>
                @empty
                    <p class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">{{ __('ui.no_messages') }}</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $messages->links() }}</div>
        </section>
    </div>
</div>
