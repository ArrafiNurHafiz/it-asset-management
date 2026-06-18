<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Asset Detail') }}: {{ $asset->asset_tag }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.assets.edit', $asset) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Edit
                </a>
                <a href="{{ route('admin.assets.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Asset Information</h3>
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Asset Tag</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->asset_tag }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Model</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->model ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Serial Number</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->serial_number ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Category</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->category?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Location</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->location?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Department</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->department?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Vendor</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->vendor?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Purchase Date</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->purchase_date ? $asset->purchase_date->format('d/m/Y') : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Purchase Price</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->purchase_price ? number_format($asset->purchase_price, 2) : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Warranty Expiry</dt>
                                    <dd class="text-sm text-gray-900">{{ $asset->warranty_expiry ? $asset->warranty_expiry->format('d/m/Y') : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                                    <dd class="text-sm">
                                        @php
                                            $statusColors = [
                                                'available' => 'bg-green-100 text-green-800',
                                                'assigned' => 'bg-blue-100 text-blue-800',
                                                'maintenance' => 'bg-yellow-100 text-yellow-800',
                                                'retired' => 'bg-gray-100 text-gray-800',
                                                'lost' => 'bg-red-100 text-red-800',
                                            ];
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $statusColors[$asset->status] ?? 'bg-gray-100 text-gray-800' }}">
                                            {{ ucfirst($asset->status) }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>

                            @if ($asset->description)
                                <div class="mt-6">
                                    <dt class="text-sm font-medium text-gray-500">Description</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $asset->description }}</dd>
                                </div>
                            @endif

                            @if ($asset->specifications)
                                <div class="mt-6">
                                    <dt class="text-sm font-medium text-gray-500">Specifications</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <pre class="bg-gray-50 p-3 rounded">{{ $asset->specifications }}</pre>
                                    </dd>
                                </div>
                            @endif

                            @if ($asset->notes)
                                <div class="mt-6">
                                    <dt class="text-sm font-medium text-gray-500">Notes</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $asset->notes }}</dd>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    @if ($asset->photo)
                        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-sm font-medium text-gray-500 mb-2">Photo</h3>
                                <img src="{{ Storage::url($asset->photo) }}" alt="{{ $asset->name }}" class="w-full rounded">
                            </div>
                        </div>
                    @endif

                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6 text-center">
                            <h3 class="text-sm font-medium text-gray-500 mb-2">QR Code</h3>
                            @if ($asset->qr_code)
                                <img src="{{ Storage::url($asset->qr_code) }}" alt="QR Code for {{ $asset->asset_tag }}" class="mx-auto w-32 h-32">
                                <a href="{{ route('admin.assets.qr', $asset) }}" class="mt-2 inline-flex items-center text-sm text-indigo-600 hover:text-indigo-900">
                                    Download QR
                                </a>
                            @else
                                <p class="text-sm text-gray-400">No QR code</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
