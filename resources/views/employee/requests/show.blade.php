<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Request Detail') }}
            </h2>
            <a href="{{ route('employee.requests.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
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

                            @if ($assetRequest->rejection_reason)
                                <div class="mt-6 rounded-lg bg-red-50 p-4">
                                    <dt class="text-sm font-medium text-red-800">Rejection Reason</dt>
                                    <dd class="mt-1 text-sm text-red-700">{{ $assetRequest->rejection_reason }}</dd>
                                </div>
                            @endif

                            @if ($assetRequest->approved_by && $assetRequest->approved_at)
                                <div class="mt-6 rounded-lg bg-green-50 p-4">
                                    <dt class="text-sm font-medium text-green-800">Approval Info</dt>
                                    <dd class="mt-1 text-sm text-green-700">
                                        Approved by {{ $assetRequest->approvedBy?->name ?? 'Unknown' }} on {{ $assetRequest->approved_at->format('d/m/Y H:i') }}
                                    </dd>
                                    @if ($assetRequest->assignedAsset)
                                        <dd class="mt-1 text-sm text-green-700">
                                            Assigned Asset: {{ $assetRequest->assignedAsset->name }} ({{ $assetRequest->assignedAsset->asset_tag }})
                                        </dd>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-sm font-medium text-gray-500 mb-3">Status Timeline</h3>
                            <div class="space-y-3">
                                <div class="flex items-start gap-3">
                                    <div class="flex-shrink-0 w-2 h-2 mt-2 rounded-full bg-gray-400"></div>
                                    <div>
                                        <p class="text-sm text-gray-900">Request Submitted</p>
                                        <p class="text-xs text-gray-500">{{ $assetRequest->created_at->format('d/m/Y H:i') }}</p>
                                    </div>
                                </div>

                                @if ($assetRequest->approved_at)
                                    <div class="flex items-start gap-3">
                                        <div class="flex-shrink-0 w-2 h-2 mt-2 rounded-full bg-green-500"></div>
                                        <div>
                                            <p class="text-sm text-gray-900">Request {{ ucfirst($assetRequest->status) }}</p>
                                            <p class="text-xs text-gray-500">{{ $assetRequest->approved_at->format('d/m/Y H:i') }}</p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($assetRequest->status === 'pending')
                        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <form action="{{ route('employee.requests.cancel', $assetRequest) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this request?')">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        Cancel Request
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
