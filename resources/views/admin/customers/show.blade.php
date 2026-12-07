@extends('admin.layouts.app')

@section('title', 'Customer Details')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('admin.customers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to All Customers
        </a>
    </div>

    <!-- Profile Picture Card -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg font-medium text-gray-900">Profile Picture</h3>
            <div class="mt-4 flex items-center gap-4">
                <div class="w-24 h-24 rounded-full overflow-hidden border border-gray-300 bg-gray-100 flex items-center justify-center">
                    @if($customer->profile_picture)
                        <img src="{{ route('admin.customers.show-profile-picture', $customer) }}" alt="Customer profile" class="w-full h-full object-cover">
                    @else
                        <svg class="w-12 h-12 text-gray-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.418 0-8 2.239-8 5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1c0-2.761-3.582-5-8-5Z"/>
                        </svg>
                    @endif
                </div>
                <div>
                    @if($customer->profile_picture)
                        <a href="{{ route('admin.customers.download-profile-picture', $customer) }}" class="text-indigo-600 hover:text-indigo-900">Download Profile Picture</a>
                    @else
                        <p class="text-gray-500 text-sm">No profile picture uploaded</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Customer Info Card -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-medium text-gray-900">Customer Information</h3>
                <span
                    class="px-3 py-1 text-xs font-medium rounded-full 
                    {{ $customer->is_phone_verified ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                    {{ $customer->is_phone_verified ? 'Verified' : 'Unverified' }}
                </span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Name</span>
                    <span class="text-base text-gray-900">{{ $customer->name }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Email</span>
                    <span class="text-base text-gray-900">{{ $customer->email }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Phone</span>
                    <span class="text-base text-gray-900">{{ $customer->phone }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Address</span>
                    <span class="text-base text-gray-900">{{ $customer->address }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Area</span>
                    <span class="text-base text-gray-900">{{ $customer->area }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Next Service Reminder</span>
                    <span class="text-base text-gray-900">{{ $customer->next_service_reminder }}</span>
                </div>
                @php
                    $primaryPurifier = $customer->purifiers->first();
                @endphp
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Latitude</span>
                    <span class="text-base text-gray-900">{{ $primaryPurifier?->latitude ?? '-' }}</span>
                </div>
                <div class="flex flex-col space-y-1">
                    <span class="text-sm text-gray-500">Longitude</span>
                    <span class="text-base text-gray-900">{{ $primaryPurifier?->longitude ?? '-' }}</span>
                </div>
                <div class="flex flex-col space-y-1 md:col-span-2">
                    <span class="text-sm text-gray-500">Location Address</span>
                    <span class="text-base text-gray-900">{{ $primaryPurifier?->location_address ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ID Proof Card -->
    @if($customer->id_proof)
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg font-medium text-gray-900">ID Proof</h3>
            <div class="mt-4">
                <!-- Thumbnail -->
                <img id="idProofThumbnail" src="{{ route('admin.customers.show-id-proof', $customer) }}" alt="ID Proof Thumbnail" class="h-24 w-24 object-cover rounded-lg cursor-pointer hover:opacity-75 transition">

                <!-- Modal -->
                <div id="idProofModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75" style="display: none;">
                    <div class="max-w-3xl max-h-full p-4 relative">
                        <span id="closeModal" class="absolute top-0 right-0 mt-4 mr-4 text-white text-3xl cursor-pointer hover:text-gray-300">&times;</span>
                        <img src="{{ route('admin.customers.show-id-proof', $customer) }}" alt="ID Proof" class="max-w-full max-h-[90vh] rounded-lg">
                    </div>
                </div>

                <div class="mt-4">
                    <a href="{{ route('admin.customers.download-id-proof', $customer) }}" class="text-indigo-600 hover:text-indigo-900">Download ID Proof</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const thumbnail = document.getElementById('idProofThumbnail');
            const modal = document.getElementById('idProofModal');
            const closeModal = document.getElementById('closeModal');

            if (thumbnail && modal && closeModal) {
                thumbnail.addEventListener('click', function () {
                    modal.style.display = 'flex';
                    document.body.style.overflow = 'hidden'; // Prevent scrolling
                });

                function hideModal() {
                    modal.style.display = 'none';
                    document.body.style.overflow = ''; // Restore scrolling
                }

                closeModal.addEventListener('click', hideModal);

                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        hideModal();
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && modal.style.display === 'flex') {
                        hideModal();
                    }
                });
            }
        });
    </script>
    @endif

    <!-- Purifiers and Subscriptions Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Purifiers Section -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900">Purifiers</h3>
                <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                    Total: {{ $customer->purifiers->count() }}
                </span>
            </div>

            @if($customer->purifiers->count() > 0)
            <div class="space-y-4">
                @foreach($customer->purifiers as $purifier)
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <!-- Purifier Card Content (same as before) -->
                    <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <span class="w-3 h-3 rounded-full 
                                            {{ $purifier->type === 'ro' ? 'bg-purple-400' : 'bg-blue-400' }}">
                                </span>
                                <h4 class="text-base font-medium text-gray-900">{{ $purifier->serial_number }}</h4>
                            </div>
                            <span class="text-sm text-gray-500">{{ ucfirst($purifier->type) }}</span>
                        </div>
                    </div>

                    <div class="p-4 space-y-4">
                        <!-- Rest of the purifier card content remains the same -->
                        @include('admin.customers.partials.purifier-details', ['purifier' => $purifier])
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <p class="text-gray-500">No purifiers assigned</p>
            </div>
            @endif
        </div>

        <!-- Subscriptions Section -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900">Active Subscriptions</h3>
                @php
                $activeSubscriptions = $customer->subscriptions
                ->where('status', 'active')
                ->where('end_date', '>', now());
                @endphp
                <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                    Active: {{ $activeSubscriptions->count() }}
                </span>
            </div>

            @if($activeSubscriptions->isNotEmpty())
            <div class="space-y-4">
                @foreach($activeSubscriptions as $subscription)
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <!-- Subscription Card Content (same as before) -->
                    <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-medium text-gray-900">{{ $subscription->plan->name }}</h4>
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-indigo-100 text-indigo-800">
                                ₹{{ number_format($subscription->plan->price) }}
                            </span>
                        </div>
                    </div>

                    <div class="p-4 space-y-4">
                        <!-- Rest of the subscription card content remains the same -->
                        @include('admin.customers.partials.subscription-details', ['subscription' => $subscription])
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="bg-white shadow rounded-lg p-6 text-center">
                <p class="text-gray-500">No active subscriptions</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection