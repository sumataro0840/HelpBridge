<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">応募一覧</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('status') }}</div>
            @endif

            <div class="mb-5 rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                <a href="{{ route('help-requests.show', $helpRequest) }}" class="text-lg font-semibold text-blue-700">{{ $helpRequest->title }}</a>
            </div>

            <div class="grid gap-4">
                @forelse($applications as $application)
                    <div class="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $application->helper->name }}</div>
                                <div class="mt-1 text-sm text-gray-600">{{ $application->helper->languages }}</div>
                                <p class="mt-4 whitespace-pre-line text-gray-700">{{ $application->comment }}</p>
                            </div>
                            <span class="w-fit rounded bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ $application->status }}</span>
                        </div>

                        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                            @can('viewAny', [\App\Models\Message::class, $application])
                                <a href="{{ route('application-messages.index', $application) }}" class="rounded-md border border-blue-200 px-4 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">チャット</a>
                            @endcan

                            @can('accept', $application)
                                <form method="POST" action="{{ route('applications.accept', $application) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-primary-button>採用する</x-primary-button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="rounded-md border border-gray-200 bg-white p-8 text-center text-gray-600">応募はまだありません。</div>
                @endforelse
            </div>

            <div class="mt-6">{{ $applications->links() }}</div>
        </div>
    </div>
</x-app-layout>
