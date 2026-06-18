<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Review Request') }}: {{ $assetRequest->title }}
            </h2>
            <a href="{{ route('manager.requests.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Back
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Request Information</h3>
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Employee</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->user?->name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Department</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->user?->department?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Title</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->title }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Priority</dt>
                                    <dd class="text-sm">
                                        @php
                                            $priorityColors = [
                                                'low' => 'bg-gray-100 text-gray-800',
                                                'medium' => 'bg-blue-100 text-blue-800',
                                                'high' => 'bg-orange-100 text-orange-800',
                                                'urgent' => 'bg-red-100 text-red-800',
                                            ];
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $priorityColors[$assetRequest->priority] ?? 'bg-gray-100 text-gray-800' }}">
                                            {{ ucfirst($assetRequest->priority) }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                                    <dd class="text-sm">
                                        @php
                                            $statusColors = [
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'approved' => 'bg-green-100 text-green-800',
                                                'rejected' => 'bg-red-100 text-red-800',
                                                'cancelled' => 'bg-gray-100 text-gray-800',
                                                'fulfilled' => 'bg-blue-100 text-blue-800',
                                            ];
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $statusColors[$assetRequest->status] ?? 'bg-gray-100 text-gray-800' }}">
                                            {{ ucfirst($assetRequest->status) }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Category</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->category?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Specific Asset</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->asset?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Submitted</dt>
                                    <dd class="text-sm text-gray-900">{{ $assetRequest->created_at->format('d/m/Y H:i') }}</dd>
                                </div>
                            </dl>

                            @if ($assetRequest->description)
                                <div class="mt-6">
                                    <dt class="text-sm font-medium text-gray-500">Description</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $assetRequest->description }}</dd>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    @if ($assetRequest->status === 'pending')
                        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-sm font-medium text-gray-500 mb-3">Approve Request</h3>
                                <form action="{{ route('manager.requests.approve', $assetRequest) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="mb-3">
                                        <x-input-label for="approve_asset_id" :value="__('Assign Asset (Optional)')" />
                                        <select id="approve_asset_id" name="assigned_asset_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                            <option value="">No specific asset</option>
                                            @foreach ($availableAssets as $id => $name)
                                                <option value="{{ $id }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-500 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        Approve
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-sm font-medium text-gray-500 mb-3">Reject Request</h3>
                                <form action="{{ route('manager.requests.reject', $assetRequest) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="mb-3">
                                        <x-input-label for="rejection_reason" :value="__('Reason *')" />
                                        <textarea id="rejection_reason" name="rejection_reason" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required></textarea>
                                        <x-input-error :messages="$errors->get('rejection_reason')" class="mt-2" />
                                    </div>
                                    <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-sm font-medium text-gray-500 mb-3">Resolution</h3>
                                @if ($assetRequest->status === 'approved')
                                    <div class="rounded-lg bg-green-50 p-4">
                                        <p class="text-sm text-green-800">Approved by {{ $assetRequest->approvedBy?->name ?? 'Unknown' }}</p>
                                        <p class="text-xs text-green-600 mt-1">{{ $assetRequest->approved_at?->format('d/m/Y H:i') }}</p>
                                        @if ($assetRequest->assignedAsset)
                                            <p class="text-sm text-green-700 mt-2">Asset: {{ $assetRequest->assignedAsset->name }}</p>
                                        @endif
                                    </div>
                                @elseif ($assetRequest->status === 'rejected')
                                    <div class="rounded-lg bg-red-50 p-4">
                                        <p class="text-sm text-red-800">Rejected</p>
                                        <p class="text-sm text-red-700 mt-1">{{ $assetRequest->rejection_reason }}</p>
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500">{{ ucfirst($assetRequest->status) }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
