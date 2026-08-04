<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">つぶやきを編集</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('tweets.update', $tweet) }}" enctype="multipart/form-data" class="space-y-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                @method('PUT')
                @include('tweets._form', ['buttonText' => '更新'])
            </form>
        </div>
    </div>
</x-app-layout>
