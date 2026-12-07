@extends('admin.layouts.app')

@section('title', 'Edit Customer')

@section('content')
    <div class="max-w-6xl mx-auto">
        <form id="customerForm" action="{{ route('admin.customers.update', $customer) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @php
                $purifier = $customer->purifiers->first();
                $installationDate = $purifier && $purifier->installation_date ? $purifier->installation_date->format('Y-m-d') : '';
            @endphp

            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Customer Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="first_name" id="first_name"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('first_name') border-red-500 @enderror"
                                   value="{{ old('first_name', $customer->first_name) }}"
                                   placeholder="Enter full name"
                                   required>
                            @error('first_name')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" name="phone" id="phone"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('phone') border-red-500 @enderror"
                                   value="{{ old('phone', $customer->phone) }}"
                                   placeholder="10-digit phone number"
                                   inputmode="numeric"
                                   maxlength="10"
                                   minlength="10"
                                   pattern="[0-9]{10}"
                                   oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)"
                                   required>
                            @error('phone')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="email" id="email"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('email') border-red-500 @enderror"
                                   value="{{ old('email', $customer->email) }}"
                                   placeholder="customer@example.com">
                            @error('email')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700">
                                Address <span class="text-red-500">*</span>
                            </label>
                            <textarea name="address" id="address" rows="3"
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('address') border-red-500 @enderror"
                                      placeholder="Full address"
                                      required>{{ old('address', $customer->address) }}</textarea>
                            @error('address')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Customer Profile Picture</h3>
                    <div class="max-w-3xl rounded-xl border border-gray-200 bg-gradient-to-b from-gray-50 to-white p-4 sm:p-5">
                        <input type="file" name="profile_picture" id="profile_picture"
                               class="hidden @error('profile_picture') border-red-500 @enderror"
                               accept=".jpg,.jpeg,.png,.webp">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:items-center">
                            <div class="order-2 md:order-1">
                                <p class="text-base font-semibold text-gray-900">Profile Picture</p>
                                <p class="text-sm text-gray-600 mt-1">Upload a clear face photo. JPG, PNG or WEBP up to 5MB.</p>

                                @if($customer->profile_picture)
                                    <p class="mt-2 text-sm text-blue-700">Current: <a href="{{ route('admin.customers.download-profile-picture', $customer) }}" class="font-semibold hover:underline">Download</a></p>
                                @endif

                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <button type="button" id="removeProfilePicture"
                                            class="hidden inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-200">
                                        Remove
                                    </button>
                                </div>

                                <button type="button" id="profileCameraButton"
                                        class="mt-3 inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-white shadow-sm"
                                        style="background-color: #1877F2;">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h1l1.2-1.6A2 2 0 019 4h6a2 2 0 011.8 1.1L18 7h1a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16a3 3 0 100-6 3 3 0 000 6z"/>
                                    </svg>
                                    Update Photo
                                </button>

                                <p id="profileFileName" class="mt-3 text-xs text-gray-500">No file selected</p>

                                @error('profile_picture')
                                    <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="order-1 md:order-2 flex justify-center md:justify-end">
                                <div class="relative shrink-0">
                                    <div id="profilePreviewCircle" class="relative rounded-full overflow-hidden shadow-md bg-gradient-to-br from-gray-100 via-gray-50 to-white" style="width: 160px; height: 160px; min-width: 160px; min-height: 160px; max-width: 160px; max-height: 160px; aspect-ratio: 1 / 1; border-radius: 9999px; border: 3px solid #D1D5DB; padding: 8px; box-sizing: border-box;">
                                        <img id="profilePreviewImage"
                                             src="{{ $customer->profile_picture ? route('admin.customers.show-profile-picture', $customer) : '' }}"
                                             data-existing-src="{{ $customer->profile_picture ? route('admin.customers.show-profile-picture', $customer) : '' }}"
                                             alt="Profile preview"
                                             class="absolute inset-0 w-full h-full object-cover object-center rounded-full {{ $customer->profile_picture ? '' : 'hidden' }}"
                                             style="width: 100%; height: 100%; aspect-ratio: 1 / 1; border-radius: 9999px;">
                                        <div id="profilePreviewPlaceholder" class="absolute inset-0 w-full h-full flex items-center justify-center {{ $customer->profile_picture ? 'hidden' : '' }}">
                                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                                <svg class="w-20 h-20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.418 0-8 2.239-8 5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1c0-2.761-3.582-5-8-5Z"/>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Area and Service Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center justify-between">
                                <label for="area" class="block text-sm font-medium text-gray-700">
                                    Area <span class="text-red-500">*</span>
                                </label>
                                <a href="{{ route('admin.settings.masters.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Manage Areas</a>
                            </div>
                            <select name="area" id="area"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('area') border-red-500 @enderror"
                                    required>
                                <option value="">Select Area</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area }}" {{ old('area', $customer->area) === $area ? 'selected' : '' }}>{{ $area }}</option>
                                @endforeach
                            </select>
                            @error('area')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror

                            <button type="button" id="fetchCurrentLocation"
                                    class="mt-3 inline-flex items-center px-3 py-2 border border-indigo-300 rounded-md text-xs font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100">
                                Use Current Location
                            </button>
                            <p id="locationStatus" class="mt-2 text-xs text-gray-500"></p>
                            <p id="locationCoordinates" class="mt-1 text-xs text-gray-500"></p>
                        </div>

                        <div>
                            <label for="next_service_reminder" class="block text-sm font-medium text-gray-700">
                                Next Service Reminder
                            </label>
                            <select name="next_service_reminder" id="next_service_reminder"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('next_service_reminder') border-red-500 @enderror">
                                <option value="">Select Reminder Period</option>
                                <option value="3 Months" {{ old('next_service_reminder', $customer->next_service_reminder) === '3 Months' ? 'selected' : '' }}>3 Months</option>
                                <option value="6 Months" {{ old('next_service_reminder', $customer->next_service_reminder) === '6 Months' ? 'selected' : '' }}>6 Months</option>
                                <option value="12 Months" {{ old('next_service_reminder', $customer->next_service_reminder) === '12 Months' ? 'selected' : '' }}>12 Months</option>
                            </select>
                            @error('next_service_reminder')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="location_address" class="block text-sm font-medium text-gray-700">Detected Location Address</label>
                            <textarea name="location_address" id="location_address" rows="2"
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-50 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('location_address') border-red-500 @enderror"
                                      placeholder="Click 'Use Current Location' to fetch address">{{ old('location_address', $purifier?->location_address) }}</textarea>
                            @error('location_address')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror

                            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $purifier?->latitude) }}">
                            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $purifier?->longitude) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Purifier and Documents</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="installation_date" class="block text-sm font-medium text-gray-700">
                                Date of Installation
                            </label>
                            <input type="date" name="installation_date" id="installation_date"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('installation_date') border-red-500 @enderror"
                                   value="{{ old('installation_date', $installationDate) }}">
                            @error('installation_date')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="purifier_code" class="block text-sm font-medium text-gray-700">
                                Purifier Code
                            </label>
                            <input type="text" name="purifier_code" id="purifier_code"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('purifier_code') border-red-500 @enderror"
                                   value="{{ old('purifier_code', $purifier ? $purifier->purifier_code : '') }}"
                                   placeholder="Enter purifier code">
                            @error('purifier_code')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="purifier_type" class="block text-sm font-medium text-gray-700">
                                Purifier Type
                            </label>
                            <select name="purifier_type" id="purifier_type"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('purifier_type') border-red-500 @enderror">
                                <option value="">Select Type</option>
                                <option value="ro" {{ old('purifier_type', $purifier ? $purifier->type : '') === 'ro' ? 'selected' : '' }}>RO</option>
                                <option value="alkaline" {{ old('purifier_type', $purifier ? $purifier->type : '') === 'alkaline' ? 'selected' : '' }}>Alkaline</option>
                            </select>
                            @error('purifier_type')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="id_proof" class="block text-sm font-medium text-gray-700">
                                ID Proof (PDF/JPG/PNG - Max 5MB)
                            </label>
                            @if($customer->id_proof)
                                <div class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-md">
                                    <p class="text-sm text-blue-700">
                                        Current ID Proof: <a href="{{ route('admin.customers.download-id-proof', $customer) }}" class="font-semibold hover:underline">Download</a>
                                    </p>
                                </div>
                            @endif
                            <input type="file" name="id_proof" id="id_proof"
                                   class="mt-2 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('id_proof') border-red-500 @enderror"
                                   accept=".pdf,.jpg,.jpeg,.png">
                            <p class="mt-1 text-sm text-gray-500">Leave empty to keep current file. Accepted formats: PDF, JPG, PNG (Max 5MB)</p>
                            @error('id_proof')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="mt-6 flex justify-between items-center">
        <a href="{{ route('admin.customers.index') }}"
           class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Customers
        </a>

        <button type="submit" form="customerForm"
                class="inline-flex items-center px-6 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Update Customer
        </button>
    </div>

    <script>
        const profilePictureInput = document.getElementById('profile_picture');
        const profilePreviewImage = document.getElementById('profilePreviewImage');
        const profilePreviewPlaceholder = document.getElementById('profilePreviewPlaceholder');
        const removeProfilePictureButton = document.getElementById('removeProfilePicture');
        const profileCameraButton = document.getElementById('profileCameraButton');
        const profileFileName = document.getElementById('profileFileName');
        let currentProfileObjectUrl = null;
        const existingProfileSrc = profilePreviewImage?.dataset.existingSrc || '';

        function resetProfilePreview() {
            if (currentProfileObjectUrl) {
                URL.revokeObjectURL(currentProfileObjectUrl);
                currentProfileObjectUrl = null;
            }

            if (existingProfileSrc) {
                profilePreviewImage.src = existingProfileSrc;
                profilePreviewImage.classList.remove('hidden');
                profilePreviewPlaceholder.classList.add('hidden');
            } else {
                profilePreviewImage.src = '';
                profilePreviewImage.classList.add('hidden');
                profilePreviewPlaceholder.classList.remove('hidden');
            }

            removeProfilePictureButton.classList.add('hidden');
            profileFileName.textContent = 'No file selected';
        }

        function applyProfilePreview(file) {
            if (currentProfileObjectUrl) {
                URL.revokeObjectURL(currentProfileObjectUrl);
            }
            currentProfileObjectUrl = URL.createObjectURL(file);
            profilePreviewImage.src = currentProfileObjectUrl;
            profilePreviewImage.classList.remove('hidden');
            profilePreviewPlaceholder.classList.add('hidden');
            removeProfilePictureButton.classList.remove('hidden');
            profileFileName.textContent = file.name;
        }

        if (profilePictureInput) {
            profileCameraButton?.addEventListener('click', () => profilePictureInput.click());

            profilePictureInput.addEventListener('change', function () {
                const file = this.files && this.files[0];

                if (!file) {
                    resetProfilePreview();
                    return;
                }

                applyProfilePreview(file);
            });

            removeProfilePictureButton?.addEventListener('click', function () {
                profilePictureInput.value = '';
                resetProfilePreview();
            });

            resetProfilePreview();
        }

        function normalizeAreaName(value) {
            return (value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
        }

        function findMatchingArea(areaSelect, detectedArea) {
            if (!areaSelect || !detectedArea) {
                return null;
            }

            const detected = normalizeAreaName(detectedArea);

            return Array.from(areaSelect.options).find((option) => {
                const current = normalizeAreaName(option.value);
                return current && (current === detected || current.includes(detected) || detected.includes(current));
            });
        }

        async function reverseGeocode(latitude, longitude) {
            const providers = [
                `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${latitude}&longitude=${longitude}&localityLanguage=en`,
                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=en&lat=${latitude}&lon=${longitude}`,
            ];

            for (const url of providers) {
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) {
                        continue;
                    }

                    const data = await response.json();

                    if (url.includes('bigdatacloud')) {
                        const city = data.city || data.locality || data.principalSubdivision || '';
                        const address = [
                            data.locality || data.city || data.principalSubdivision || '',
                            data.postcode || '',
                            data.countryName || '',
                        ].filter(Boolean).join(', ');

                        if (address) {
                            return {
                                displayAddress: address,
                                detectedArea: data.locality || data.city || '',
                                city,
                            };
                        }
                    } else {
                        const city = data.address?.city || data.address?.town || data.address?.state_district || data.address?.state || '';
                        if (data.display_name) {
                            return {
                                displayAddress: data.display_name,
                                detectedArea: data.address?.suburb || data.address?.neighbourhood || data.address?.city_district || data.address?.city || data.address?.town || '',
                                city,
                            };
                        }
                    }
                } catch (error) {
                    // Try next provider when one provider fails.
                }
            }

            return {
                displayAddress: `${latitude}, ${longitude}`,
                detectedArea: '',
                city: '',
            };
        }

        function getBestCurrentPosition() {
            return new Promise((resolve, reject) => {
                let bestPosition = null;
                let watchId = null;

                const finish = () => {
                    if (watchId !== null) {
                        navigator.geolocation.clearWatch(watchId);
                    }

                    if (bestPosition) {
                        resolve(bestPosition);
                    } else {
                        reject(new Error('No location fix received'));
                    }
                };

                const timeoutId = setTimeout(finish, 10000);

                watchId = navigator.geolocation.watchPosition(
                    (position) => {
                        const accuracy = position.coords.accuracy || Number.MAX_SAFE_INTEGER;

                        if (!bestPosition || accuracy < (bestPosition.coords.accuracy || Number.MAX_SAFE_INTEGER)) {
                            bestPosition = position;
                        }

                        locationStatus.textContent = `Getting better GPS fix... accuracy: ${Math.round(accuracy)}m`;
                        locationStatus.className = 'mt-2 text-xs text-gray-500';

                        if (accuracy <= 50) {
                            clearTimeout(timeoutId);
                            finish();
                        }
                    },
                    (error) => {
                        clearTimeout(timeoutId);
                        if (watchId !== null) {
                            navigator.geolocation.clearWatch(watchId);
                        }
                        reject(error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0,
                    }
                );
            });
        }

        const fetchCurrentLocationButton = document.getElementById('fetchCurrentLocation');
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const locationAddressInput = document.getElementById('location_address');
        const locationStatus = document.getElementById('locationStatus');
        const locationCoordinates = document.getElementById('locationCoordinates');

        if (fetchCurrentLocationButton) {
            fetchCurrentLocationButton.addEventListener('click', async function () {
                if (!navigator.geolocation) {
                    locationStatus.textContent = 'Geolocation is not supported by this browser.';
                    locationStatus.className = 'mt-2 text-xs text-red-600';
                    return;
                }

                fetchCurrentLocationButton.disabled = true;
                fetchCurrentLocationButton.classList.add('opacity-70', 'cursor-not-allowed');
                locationStatus.textContent = 'Fetching your current location...';
                locationStatus.className = 'mt-2 text-xs text-gray-500';
                locationCoordinates.textContent = '';

                try {
                    const position = await getBestCurrentPosition();
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
                    const accuracy = Math.round(position.coords.accuracy || 0);

                    latitudeInput.value = Number(latitude).toFixed(8);
                    longitudeInput.value = Number(longitude).toFixed(8);
                    locationCoordinates.textContent = `Lat: ${latitudeInput.value}, Lng: ${longitudeInput.value}${accuracy ? ` (accuracy ~${accuracy}m)` : ''}`;

                    const geoData = await reverseGeocode(latitudeInput.value, longitudeInput.value);
                    locationAddressInput.value = geoData.displayAddress;

                    const areaSelect = document.getElementById('area');
                    const matchingOption = findMatchingArea(areaSelect, geoData.detectedArea);
                    if (matchingOption) {
                        areaSelect.value = matchingOption.value;
                    }

                    locationStatus.textContent = 'Location fetched successfully.';
                    if (accuracy > 500) {
                        locationStatus.textContent = `Location fetched, but accuracy is low (~${accuracy}m). Move near a window/open sky and retry for better precision.`;
                        locationStatus.className = 'mt-2 text-xs text-yellow-600';
                    } else {
                        locationStatus.className = 'mt-2 text-xs text-green-600';
                    }

                    if (geoData.city) {
                        locationStatus.textContent += ` Detected city: ${geoData.city}.`;
                    }
                } catch (error) {
                    let errorMessage = 'Unable to fetch location.';

                    if (error.code === error.PERMISSION_DENIED) {
                        errorMessage = 'Location permission denied. Please allow location access.';
                    } else if (error.code === error.POSITION_UNAVAILABLE) {
                        errorMessage = 'Location information is unavailable.';
                    } else if (error.code === error.TIMEOUT) {
                        errorMessage = 'Location request timed out. Please try again.';
                    }

                    locationStatus.textContent = errorMessage;
                    locationStatus.className = 'mt-2 text-xs text-red-600';
                } finally {
                    fetchCurrentLocationButton.disabled = false;
                    fetchCurrentLocationButton.classList.remove('opacity-70', 'cursor-not-allowed');
                }
            });
        }
    </script>
@endsection
