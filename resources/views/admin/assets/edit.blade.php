<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Edit Asset') }}: {{ $asset->asset_tag }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.assets.update', $asset) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="mb-4">
                                <x-input-label for="name" :value="__('Name *')" />
                                <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name', $asset->name)" required autofocus />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="model" :value="__('Model')" />
                                <x-text-input id="model" class="mt-1 block w-full" type="text" name="model" :value="old('model', $asset->model)" />
                                <x-input-error :messages="$errors->get('model')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="serial_number" :value="__('Serial Number')" />
                                <x-text-input id="serial_number" class="mt-1 block w-full" type="text" name="serial_number" :value="old('serial_number', $asset->serial_number)" />
                                <x-input-error :messages="$errors->get('serial_number')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="category_id" :value="__('Category')" />
                                <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Category</option>
                                    @foreach ($categories as $id => $name)
                                        <option value="{{ $id }}" @selected(old('category_id', $asset->category_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="location_id" :value="__('Location')" />
                                <select id="location_id" name="location_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Location</option>
                                    @foreach ($locations as $id => $name)
                                        <option value="{{ $id }}" @selected(old('location_id', $asset->location_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="department_id" :value="__('Department')" />
                                <select id="department_id" name="department_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Department</option>
                                    @foreach ($departments as $id => $name)
                                        <option value="{{ $id }}" @selected(old('department_id', $asset->department_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="vendor_id" :value="__('Vendor')" />
                                <select id="vendor_id" name="vendor_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $id => $name)
                                        <option value="{{ $id }}" @selected(old('vendor_id', $asset->vendor_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('vendor_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="purchase_date" :value="__('Purchase Date')" />
                                <x-text-input id="purchase_date" class="mt-1 block w-full" type="date" name="purchase_date" :value="old('purchase_date', $asset->purchase_date?->format('Y-m-d'))" />
                                <x-input-error :messages="$errors->get('purchase_date')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="purchase_price" :value="__('Purchase Price')" />
                                <x-text-input id="purchase_price" class="mt-1 block w-full" type="number" step="0.01" min="0" name="purchase_price" :value="old('purchase_price', $asset->purchase_price)" />
                                <x-input-error :messages="$errors->get('purchase_price')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="warranty_expiry" :value="__('Warranty Expiry')" />
                                <x-text-input id="warranty_expiry" class="mt-1 block w-full" type="date" name="warranty_expiry" :value="old('warranty_expiry', $asset->warranty_expiry?->format('Y-m-d'))" />
                                <x-input-error :messages="$errors->get('warranty_expiry')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="status" :value="__('Status')" />
                                <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="available" @selected(old('status', $asset->status) === 'available')>Available</option>
                                    <option value="assigned" @selected(old('status', $asset->status) === 'assigned')>Assigned</option>
                                    <option value="maintenance" @selected(old('status', $asset->status) === 'maintenance')>Maintenance</option>
                                    <option value="retired" @selected(old('status', $asset->status) === 'retired')>Retired</option>
                                    <option value="lost" @selected(old('status', $asset->status) === 'lost')>Lost</option>
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="photo" :value="__('Photo')" />
                                @if ($asset->photo)
                                    <div class="mt-1 mb-2">
                                        <img src="{{ Storage::url($asset->photo) }}" alt="Current photo" class="h-24 w-24 object-cover rounded">
                                        <p class="text-xs text-gray-500 mt-1">Current photo</p>
                                    </div>
                                @endif
                                <input id="photo" type="file" name="photo" accept="image/*"
                                       class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100">
                                <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mb-4">
                            <x-input-label for="specifications" :value="__('Specifications (JSON)')" />
                            <textarea id="specifications" name="specifications" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('specifications', $asset->specifications) }}</textarea>
                            <x-input-error :messages="$errors->get('specifications')" class="mt-2" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $asset->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div class="mb-4">
                            <x-input-label for="notes" :value="__('Notes')" />
                            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $asset->notes) }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                            <a href="{{ route('admin.assets.index') }}">
                                <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
