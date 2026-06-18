<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Edit License') }}: {{ $license->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('admin.licenses.update', $license) }}">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="mb-4">
                                <x-input-label for="name" :value="__('Name *')" />
                                <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name', $license->name)" required autofocus />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="product_key" :value="__('Product Key')" />
                                <x-text-input id="product_key" class="mt-1 block w-full" type="text" name="product_key" :value="old('product_key', $license->product_key)" />
                                <x-input-error :messages="$errors->get('product_key')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="vendor_id" :value="__('Vendor')" />
                                <select id="vendor_id" name="vendor_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $id => $name)
                                        <option value="{{ $id }}" @selected(old('vendor_id', $license->vendor_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('vendor_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="category_id" :value="__('Category')" />
                                <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Category</option>
                                    @foreach ($categories as $id => $name)
                                        <option value="{{ $id }}" @selected(old('category_id', $license->category_id) == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="seats" :value="__('Seats *')" />
                                <x-text-input id="seats" class="mt-1 block w-full" type="number" min="1" name="seats" :value="old('seats', $license->seats)" required />
                                <x-input-error :messages="$errors->get('seats')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="license_type" :value="__('License Type')" />
                                <select id="license_type" name="license_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="perpetual" @selected(old('license_type', $license->license_type) === 'perpetual')>Perpetual</option>
                                    <option value="subscription" @selected(old('license_type', $license->license_type) === 'subscription')>Subscription</option>
                                    <option value="annual" @selected(old('license_type', $license->license_type) === 'annual')>Annual</option>
                                </select>
                                <x-input-error :messages="$errors->get('license_type')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="purchase_date" :value="__('Purchase Date')" />
                                <x-text-input id="purchase_date" class="mt-1 block w-full" type="date" name="purchase_date" :value="old('purchase_date', $license->purchase_date?->format('Y-m-d'))" />
                                <x-input-error :messages="$errors->get('purchase_date')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="expiry_date" :value="__('Expiry Date')" />
                                <x-text-input id="expiry_date" class="mt-1 block w-full" type="date" name="expiry_date" :value="old('expiry_date', $license->expiry_date?->format('Y-m-d'))" />
                                <x-input-error :messages="$errors->get('expiry_date')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="cost" :value="__('Cost')" />
                                <x-text-input id="cost" class="mt-1 block w-full" type="number" step="0.01" min="0" name="cost" :value="old('cost', $license->cost)" />
                                <x-input-error :messages="$errors->get('cost')" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="status" :value="__('Status')" />
                                <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="active" @selected(old('status', $license->status) === 'active')>Active</option>
                                    <option value="expired" @selected(old('status', $license->status) === 'expired')>Expired</option>
                                    <option value="cancelled" @selected(old('status', $license->status) === 'cancelled')>Cancelled</option>
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mb-4">
                            <x-input-label for="notes" :value="__('Notes')" />
                            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $license->notes) }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                            <a href="{{ route('admin.licenses.index') }}">
                                <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
