<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Edit Assignment') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.assignments.update', $assignment) }}">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="mb-4">
                                <x-input-label for="asset_id" :value="__('Asset *')" />
                                <select id="asset_id" name="asset_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">Select Asset</option>
                                    @foreach ($assets as $id => $name)
                                        <option value="{{ $id }}" @selected(old('asset_id', $assignment->asset_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="user_id" :value="__('Employee *')" />
                                <select id="user_id" name="user_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">Select Employee</option>
                                    @foreach ($users as $id => $name)
                                        <option value="{{ $id }}" @selected(old('user_id', $assignment->user_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="expected_return_at" :value="__('Expected Return Date')" />
                                <x-text-input id="expected_return_at" class="mt-1 block w-full" type="date" name="expected_return_at" :value="old('expected_return_at', $assignment->expected_return_at?->format('Y-m-d'))" />
                                <x-input-error :messages="$errors->get('expected_return_at')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="condition_on_assign" :value="__('Condition on Assign')" />
                                <textarea id="condition_on_assign" name="condition_on_assign" rows="2" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('condition_on_assign', $assignment->condition_on_assign) }}</textarea>
                                <x-input-error :messages="$errors->get('condition_on_assign')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mb-4">
                            <x-input-label for="notes" :value="__('Notes')" />
                            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $assignment->notes) }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                            <a href="{{ route('admin.assignments.index') }}">
                                <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
