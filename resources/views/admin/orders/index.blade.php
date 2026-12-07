@extends('admin.layouts.app')

@php
    $pageTitle = $statusFilter === 'active'
        ? 'Active Subscriptions'
        : ($statusFilter === 'inactive' ? 'Inactive Subscriptions' : 'Orders');
@endphp

@section('title', $pageTitle)

@section('content')
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <div class="flex justify-between items-center gap-3 mb-6 overflow-x-auto">
                <h2 class="text-xl font-bold text-gray-900">
                    {{ $pageTitle }}
                    <span class="ml-2 text-sm font-semibold text-gray-600">({{ $filteredOrdersCount }})</span>
                </h2>
                <div class="flex flex-nowrap items-center gap-2 shrink-0">
                    <a href="{{ request()->fullUrl() }}" class="inline-flex items-center h-10 px-3 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 whitespace-nowrap">
                        Refresh
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="inline-flex items-center h-10 px-3 border border-transparent rounded-md text-sm font-medium text-white bg-green-600 hover:bg-green-700 whitespace-nowrap">
                        Export CSV
                    </a>
                </div>
            </div>

            <form id="orderFiltersForm" method="GET" action="{{ route('admin.orders.index') }}" class="mb-6">
                @if($statusFilter)
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif

                <div class="w-full flex items-center gap-3">
                    <div style="width: 50%;">
                        <select id="monthFilter" name="month" class="w-full h-10 px-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All Months</option>
                            @foreach(range(1, 12) as $month)
                                <option value="{{ $month }}" {{ (string) $monthFilter === (string) $month ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($month)->format('F') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div style="width: 50%;">
                        <select id="yearFilter" name="year" class="w-full h-10 px-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All Years</option>
                            @foreach($availableYears as $year)
                                <option value="{{ $year }}" {{ (string) $yearFilter === (string) $year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-2 text-sm text-gray-600 font-medium">
                    Showing {{ $filteredOrdersCount }} order{{ $filteredOrdersCount === 1 ? '' : 's' }}
                    @if(!empty($monthFilter) || !empty($yearFilter))
                        <a href="{{ route('admin.orders.index', array_filter(['status' => $statusFilter])) }}" class="ml-3 text-indigo-600 hover:text-indigo-800 font-semibold">
                            Clear filters
                        </a>
                    @endif
                </div>
            </form>
            
            <div class="mt-4 overflow-x-auto -mx-4 sm:mx-0">
                <div class="inline-block min-w-full">
                <table class="w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($orders as $order)
                        <tr class="cursor-pointer hover:bg-gray-50 focus-within:bg-gray-50" onclick="window.location='{{ route('admin.orders.show', ['order' => $order, 'back' => request()->fullUrl()]) }}'" tabindex="0" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location='{{ route('admin.orders.show', ['order' => $order, 'back' => request()->fullUrl()]) }}'; }">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $order->customer->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $order->plan->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ $order->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    {{ $order->payment_status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ ucfirst($order->payment_status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                No orders found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="mt-4">
                {{ $orders->links() }}
            </div>
        </div>
    </div>

    <script>
        const orderFiltersForm = document.getElementById('orderFiltersForm');
        const monthFilter = document.getElementById('monthFilter');
        const yearFilter = document.getElementById('yearFilter');

        [monthFilter, yearFilter].forEach((selectElement) => {
            selectElement?.addEventListener('change', () => {
                orderFiltersForm.submit();
            });
        });
    </script>
@endsection 