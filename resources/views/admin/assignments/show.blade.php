<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Assignment Detail') }}
            </h2>
            <div class="flex gap-2">
                @if (!$assignment->returned_at)
                    <form action="{{ route('admin.assignments.return', $assignment) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-500 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Return Asset
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.assignments.edit', $assignment) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Edit
                </a>
                <a href="{{ route('admin.assignments.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Assignment Information</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Asset</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->asset?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Asset Tag</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->asset?->asset_tag ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Employee</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->assignedUser?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Assigned By</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->assignedBy?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Assigned At</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->assigned_at->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Returned At</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->returned_at ? $assignment->returned_at->format('d/m/Y H:i') : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Expected Return</dt>
                            <dd class="text-sm text-gray-900">{{ $assignment->expected_return_at ? $assignment->expected_return_at->format('d/m/Y') : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="text-sm">
                                @if ($assignment->returned_at)
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-gray-100 text-gray-800">Returned</span>
                                @else
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-blue-100 text-blue-800">Active</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($assignment->condition_on_assign)
                        <div class="mt-6">
                            <dt class="text-sm font-medium text-gray-500">Condition on Assign</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $assignment->condition_on_assign }}</dd>
                        </div>
                    @endif

                    @if ($assignment->condition_on_return)
                        <div class="mt-6">
                            <dt class="text-sm font-medium text-gray-500">Condition on Return</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $assignment->condition_on_return }}</dd>
                        </div>
                    @endif

                    @if ($assignment->notes)
                        <div class="mt-6">
                            <dt class="text-sm font-medium text-gray-500">Notes</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $assignment->notes }}</dd>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
