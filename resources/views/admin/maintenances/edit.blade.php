<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Edit Maintenance') }}: {{ $maintenance->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.maintenances.update', $maintenance) }}">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="mb-4">
                                <x-input-label for="asset_id" :value="__('Asset *')" />
                                <select id="asset_id" name="asset_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="">Select Asset</option>
                                    @foreach ($assets as $id => $name)
                                        <option value="{{ $id }}" @selected(old('asset_id', $maintenance->asset_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="vendor_id" :value="__('Vendor')" />
                                <select id="vendor_id" name="vendor_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $id => $name)
                                        <option value="{{ $id }}" @selected(old('vendor_id', $maintenance->vendor_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('vendor_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="title" :value="__('Title *')" />
                                <x-text-input id="title" class="mt-1 block w-full" type="text" name="title" :value="old('title', $maintenance->title)" required autofocus />
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="type" :value="__('Type *')" />
                                <select id="type" name="type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="preventive" @selected(old('type', $maintenance->type) === 'preventive')>Preventive</option>
                                    <option value="corrective" @selected(old('type', $maintenance->type) === 'corrective')>Corrective</option>
                                    <option value="upgrade" @selected(old('type', $maintenance->type) === 'upgrade')>Upgrade</option>
                                    <option value="inspection" @selected(old('type', $maintenance->type) === 'inspection')>Inspection</option>
                                </select>
                                <x-input-error :messages="$errors->get('type')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="maintenance_date" :value="__('Maintenance Date *')" />
                                <x-text-input id="maintenance_date" class="mt-1 block w-full" type="datetime-local" name="maintenance_date" :value="old('maintenance_date', $maintenance->maintenance_date?->format('Y-m-d\TH:i'))" required />
                                <x-input-error :messages="$errors->get('maintenance_date')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="completion_date" :value="__('Completion Date')" />
                                <x-text-input id="completion_date" class="mt-1 block w-full" type="datetime-local" name="completion_date" :value="old('completion_date', $maintenance->completion_date?->format('Y-m-d\TH:i'))" />
                                <x-input-error :messages="$errors->get('completion_date')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="status" :value="__('Status *')" />
                                <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="scheduled" @selected(old('status', $maintenance->status) === 'scheduled')>Scheduled</option>
                                    <option value="in_progress" @selected(old('status', $maintenance->status) === 'in_progress')>In Progress</option>
                                    <option value="completed" @selected(old('status', $maintenance->status) === 'completed')>Completed</option>
                                    <option value="cancelled" @selected(old('status', $maintenance->status) === 'cancelled')>Cancelled</option>
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="priority" :value="__('Priority *')" />
                                <select id="priority" name="priority" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    <option value="low" @selected(old('priority', $maintenance->priority) === 'low')>Low</option>
                                    <option value="medium" @selected(old('priority', $maintenance->priority) === 'medium')>Medium</option>
                                    <option value="high" @selected(old('priority', $maintenance->priority) === 'high')>High</option>
                                    <option value="critical" @selected(old('priority', $maintenance->priority) === 'critical')>Critical</option>
                                </select>
                                <x-input-error :messages="$errors->get('priority')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="cost" :value="__('Cost')" />
                                <x-text-input id="cost" class="mt-1 block w-full" type="number" step="0.01" min="0" name="cost" :value="old('cost', $maintenance->cost)" />
                                <x-input-error :messages="$errors->get('cost')" class="mt-2" />
                            </div>

                            <div class="mb-4 md:col-span-2">
                                <x-input-label for="description" :value="__('Description')" />
                                <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $maintenance->description) }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            </div>

                            <div class="mb-4 md:col-span-2">
                                <x-input-label for="notes" :value="__('Notes')" />
                                <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $maintenance->notes) }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                            <a href="{{ route('admin.maintenances.index') }}">
                                <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
