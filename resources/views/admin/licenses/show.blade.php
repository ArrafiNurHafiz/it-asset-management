<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('License Detail') }}: {{ $license->name }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.licenses.edit', $license) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Edit
                </a>
                <a href="{{ route('admin.licenses.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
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
                            <h3 class="text-lg font-medium text-gray-900 mb-4">License Information</h3>
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Product Key</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->product_key ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Vendor</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->vendor?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Category</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->category?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Seats</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->used_seats }}/{{ $license->seats }} used</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">License Type</dt>
                                    <dd class="text-sm text-gray-900">{{ ucfirst($license->license_type) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Purchase Date</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->purchase_date ? $license->purchase_date->format('d/m/Y') : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Expiry Date</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->expiry_date ? $license->expiry_date->format('d/m/Y') : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Cost</dt>
                                    <dd class="text-sm text-gray-900">{{ $license->cost ? number_format($license->cost, 2) : '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                                    <dd class="text-sm">
                                        @php
                                            $statusColors = [
                                                'active' => 'bg-green-100 text-green-800',
                                                'expired' => 'bg-red-100 text-red-800',
                                                'cancelled' => 'bg-gray-100 text-gray-800',
                                            ];
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $statusColors[$license->status] ?? 'bg-gray-100 text-gray-800' }}">
                                            {{ ucfirst($license->status) }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>

                            @if ($license->notes)
                                <div class="mt-6">
                                    <dt class="text-sm font-medium text-gray-500">Notes</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $license->notes }}</dd>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Assigned Users --}}
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-6">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Assigned Users</h3>

                            @if (session('success'))
                                <div class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800">
                                    {{ session('success') }}
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                                    {{ $errors->first() }}
                                </div>
                            @endif

                            @if ($license->used_seats < $license->seats)
                                <p class="text-sm text-gray-600 mb-4">{{ $license->seats - $license->used_seats }} of {{ $license->seats }} seats available.</p>
                                <form action="{{ route('admin.licenses.assign', $license) }}" method="POST" class="mb-4 space-y-3">
                                    @csrf
                                    <select name="user_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full" required>
                                        <option value="">Select User</option>
                                        @foreach (\App\Models\User::all()->pluck('name', 'id') as $id => $name)
                                            <option value="{{ $id }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    <textarea name="notes" rows="2" placeholder="Optional notes..." class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full">{{ old('notes') }}</textarea>
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        Assign
                                    </button>
                                </form>
                            @else
                                <p class="text-sm text-amber-600 mb-4">All {{ $license->seats }} seats are used.</p>
                            @endif

                            <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">User</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Assigned By</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Assigned At</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Notes</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            @forelse ($license->licenseAssignments as $assignment)
                                                <tr>
                                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">{{ $assignment->user?->name ?? '-' }}</td>
                                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ $assignment->assignedBy?->name ?? '-' }}</td>
                                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ $assignment->assigned_at->format('d/m/Y H:i') }}</td>
                                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ $assignment->notes ?? '-' }}</td>
                                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                                        <form action="{{ route('admin.licenses.revoke', [$license, $assignment]) }}" method="POST" class="inline" onsubmit="return confirm('Revoke this license assignment?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-red-600 hover:text-red-900">Revoke</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No users assigned.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
