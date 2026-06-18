<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Activity Logs') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="mb-6 grid grid-cols-1 md:grid-cols-6 gap-4">
                        <input type="text" name="search" placeholder="Search description, type..." value="{{ request('search') }}"
                               class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">

                        <select name="log_name" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">All Log Types</option>
                            @foreach ($logNames as $name)
                                <option value="{{ $name }}" @selected(request('log_name') == $name)>{{ ucfirst($name) }}</option>
                            @endforeach
                        </select>

                        <select name="causer_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">All Users</option>
                            @foreach ($users as $id => $name)
                                <option value="{{ $id }}" @selected(request('causer_id') == $id)>{{ $name }}</option>
                            @endforeach
                        </select>

                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                               class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">

                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                               class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">

                        <div class="flex gap-2">
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                Filter
                            </button>
                            @if (request('search') || request('log_name') || request('causer_id') || request('date_from') || request('date_to'))
                                <a href="{{ route('admin.activity-logs.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Date/Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Description</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Subject Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Subject ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Properties</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($activities as $activity)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ $activity->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">{{ $activity->causer?->name ?? 'System' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            @php
                                                $subjectRoute = null;
                                                if ($activity->subject_type === 'App\Models\Asset') {
                                                    $subjectRoute = route('admin.assets.show', $activity->subject_id);
                                                }
                                            @endphp
                                            @if ($subjectRoute)
                                                <a href="{{ $subjectRoute }}" class="text-indigo-600 hover:text-indigo-900">{{ $activity->description }}</a>
                                            @else
                                                {{ $activity->description }}
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ class_basename($activity->subject_type) }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{{ $activity->subject_id ?? '-' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate">
                                            <pre class="text-xs bg-gray-50 rounded p-1 overflow-x-auto">{{ json_encode($activity->properties->toArray(), JSON_PRETTY_PRINT) }}</pre>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No activity logs found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $activities->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
