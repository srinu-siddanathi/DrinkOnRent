<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Purifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Response;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $selectedArea = trim((string) $request->query('area', ''));
        $selectedPlanId = $request->query('plan_id');

        $query = Customer::query()
            ->with([
            'subscriptions' => function($query) {
                $query->where('status', 'active')
                      ->where('end_date', '>', now())
                      ->orderBy('end_date', 'desc');
            },
            'subscriptions.plan',
            'subscriptions.purifier',
            'purifiers'
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('first_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%");
            });
        }

        if ($selectedArea !== '') {
            $query->where('area', $selectedArea);
        }

        if (!empty($selectedPlanId)) {
            $query->whereHas('subscriptions', function ($builder) use ($selectedPlanId) {
                $builder->where('plan_id', $selectedPlanId)
                    ->where('status', 'active')
                    ->where('end_date', '>', now());
            });
        }

        if ($request->query('export') === 'csv') {
            $customersForExport = (clone $query)->orderByDesc('created_at')->get();
            $filename = 'customers_' . now()->format('Ymd_His') . '.csv';

            return response()->streamDownload(function () use ($customersForExport) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Name', 'Phone', 'Area', 'Created At', 'Active Plans']);

                foreach ($customersForExport as $customer) {
                    $activePlans = $customer->subscriptions
                        ->filter(function ($subscription) {
                            return $subscription->status === 'active' && $subscription->end_date > now();
                        })
                        ->map(function ($subscription) {
                            return optional($subscription->plan)->name;
                        })
                        ->filter()
                        ->implode(' | ');

                    fputcsv($handle, [
                        $customer->first_name,
                        $customer->phone,
                        $customer->area,
                        optional($customer->created_at)->format('Y-m-d H:i:s'),
                        $activePlans,
                    ]);
                }

                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv',
            ]);
        }

        $customers = $query
            ->orderByDesc('created_at')
            ->paginate(10)
            ->appends($request->query());

        $totalCustomersCount = Customer::count();
        $filteredCustomersCount = (clone $query)->count();

        $areas = Area::query()->orderBy('name')->pluck('name');
        $plans = Plan::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.customers.index', compact(
            'customers',
            'areas',
            'plans',
            'search',
            'selectedArea',
            'selectedPlanId',
            'totalCustomersCount',
            'filteredCustomersCount'
        ));
    }

    public function show(Customer $customer)
    {
        $customer->load(['subscriptions.plan', 'purifiers.subscription.plan']);
        return view('admin.customers.show', compact('customer'));
    }

    public function create()
    {
        $areas = Area::query()->orderBy('name')->pluck('name');
        return view('admin.customers.create', compact('areas'));
    }

    public function edit(Customer $customer)
    {
        $customer->load(['purifiers.subscription.plan']);
        $areas = Area::query()->orderBy('name')->pluck('name');

        if ($customer->area && !$areas->contains($customer->area)) {
            $areas->push($customer->area);
            $areas = $areas->sort()->values();
        }

        return view('admin.customers.edit', compact('customer', 'areas'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'phone' => ['required', 'regex:/^[0-9]{10}$/', Rule::unique('customers', 'phone')->ignore($customer->id)],
            'email' => ['nullable', 'email', Rule::unique('customers', 'email')->ignore($customer->id)],
            'address' => 'required|string|max:500',
            'area' => 'required|string|max:255',
            'next_service_reminder' => 'nullable|string|in:3 Months,6 Months,12 Months',
            'id_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'purifier_code' => 'nullable|string|max:255',
            'purifier_type' => 'nullable|string|in:ro,alkaline',
            'installation_date' => 'nullable|date',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_address' => 'nullable|string|max:1000',
        ]);

        try {
            // Handle ID Proof Upload
            if ($request->hasFile('id_proof')) {
                // Delete old file if exists
                if ($customer->id_proof && Storage::disk('local')->exists('id-proofs/' . $customer->id_proof)) {
                    Storage::disk('local')->delete('id-proofs/' . $customer->id_proof);
                }

                $file = $request->file('id_proof');
                $filename = time() . '_' . $request->phone . '.' . $file->getClientOriginalExtension();
                Storage::disk('local')->putFileAs('id-proofs', $file, $filename);
                $validated['id_proof'] = $filename;
            }

            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                if ($customer->profile_picture && Storage::disk('local')->exists('customer-profiles/' . $customer->profile_picture)) {
                    Storage::disk('local')->delete('customer-profiles/' . $customer->profile_picture);
                }

                $profileFile = $request->file('profile_picture');
                $profileFilename = time() . '_profile_' . $request->phone . '.' . $profileFile->getClientOriginalExtension();
                Storage::disk('local')->putFileAs('customer-profiles', $profileFile, $profileFilename);
                $validated['profile_picture'] = $profileFilename;
            }

            // Update Customer
            $customer->update($validated);

            // Update or create Purifier if data provided
            if ($customer->purifiers->count() > 0) {
                $purifier = $customer->purifiers->first();
                if ($validated['purifier_code'] || $validated['purifier_type'] || $validated['installation_date']) {
                    $purifierData = [];
                    if ($validated['purifier_code']) $purifierData['purifier_code'] = $validated['purifier_code'];
                    if ($validated['purifier_type']) $purifierData['type'] = $validated['purifier_type'];
                    if ($validated['installation_date']) $purifierData['installation_date'] = $validated['installation_date'];
                    if (array_key_exists('latitude', $validated)) $purifierData['latitude'] = $validated['latitude'];
                    if (array_key_exists('longitude', $validated)) $purifierData['longitude'] = $validated['longitude'];
                    if (array_key_exists('location_address', $validated)) $purifierData['location_address'] = $validated['location_address'];
                    $purifier->update($purifierData);
                }
            }

            return redirect()->route('admin.customers.index')
                ->with('success', 'Customer updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error during update: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'phone' => ['required', 'regex:/^[0-9]{10}$/', Rule::unique('customers', 'phone')],
            'email' => ['nullable', 'email', Rule::unique('customers', 'email')],
            'address' => 'required|string|max:500',
            'area' => 'required|string|max:255',
            'next_service_reminder' => 'required|string|in:3 Months,6 Months,12 Months',
            'id_proof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'purifier_code' => 'required|string|max:255',
            'purifier_type' => 'required|string|in:ro,alkaline',
            'installation_date' => 'required|date',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_address' => 'nullable|string|max:1000',
        ]);

        try {
            // Handle ID Proof Upload
            if ($request->hasFile('id_proof')) {
                $file = $request->file('id_proof');
                $filename = time() . '_' . $request->phone . '.' . $file->getClientOriginalExtension();
                Storage::disk('local')->putFileAs('id-proofs', $file, $filename);
                $validated['id_proof'] = $filename;
            }

            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                $profileFile = $request->file('profile_picture');
                $profileFilename = time() . '_profile_' . $request->phone . '.' . $profileFile->getClientOriginalExtension();
                Storage::disk('local')->putFileAs('customer-profiles', $profileFile, $profileFilename);
                $validated['profile_picture'] = $profileFilename;
            }

            // Create Customer
            $customer = Customer::create($validated);

            // Create Purifier
            Purifier::create([
                'customer_id' => $customer->id,
                'purifier_code' => $validated['purifier_code'],
                'type' => $validated['purifier_type'],
                'installation_date' => $validated['installation_date'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'location_address' => $validated['location_address'] ?? null,
            ]);

            return redirect()->route('admin.customers.index')
                ->with('success', 'Customer and Purifier registered successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error during registration: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function downloadIdProof(Customer $customer)
    {
        if (!$customer->id_proof) {
            return redirect()->back()->with('error', 'ID proof not found');
        }

        $path = 'id-proofs/' . $customer->id_proof;

        if (!Storage::disk('local')->exists($path)) {
            return redirect()->back()->with('error', 'File not found');
        }

        return Storage::download($path, $customer->name . '_id_proof.' . pathinfo($customer->id_proof, PATHINFO_EXTENSION));
    }

    public function showIdProof(Customer $customer)
    {
        if (!$customer->id_proof) {
            abort(404);
        }

        $path = 'id-proofs/' . $customer->id_proof;

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $file = Storage::disk('local')->get($path);
        $type = Storage::disk('local')->mimeType($path);

        $response = Response::make($file, 200);
        $response->header("Content-Type", $type);

        return $response;
    }

    public function downloadProfilePicture(Customer $customer)
    {
        if (!$customer->profile_picture) {
            return redirect()->back()->with('error', 'Profile picture not found');
        }

        $path = 'customer-profiles/' . $customer->profile_picture;

        if (!Storage::disk('local')->exists($path)) {
            return redirect()->back()->with('error', 'File not found');
        }

        return Storage::download($path, $customer->name . '_profile_picture.' . pathinfo($customer->profile_picture, PATHINFO_EXTENSION));
    }

    public function showProfilePicture(Customer $customer)
    {
        if (!$customer->profile_picture) {
            abort(404);
        }

        $path = 'customer-profiles/' . $customer->profile_picture;

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $file = Storage::disk('local')->get($path);
        $type = Storage::disk('local')->mimeType($path);

        $response = Response::make($file, 200);
        $response->header("Content-Type", $type);

        return $response;
    }

    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json(['customers' => []]);
        }

                $customers = Customer::with([
            'subscriptions' => function($q) {
                $q->where('status', 'active')
                  ->where('end_date', '>', now())
                  ->orderBy('end_date', 'desc');
            },
            'subscriptions.plan',
            'subscriptions.purifier',
            'purifiers'
        ])
        ->where(function ($q) use ($query) {
            $q->where('first_name', 'like', "%{$query}%")
              ->orWhere('phone', 'like', "%{$query}%")
              ->orWhere('area', 'like', "%{$query}%");
        })
        ->orderByDesc('created_at')
        ->limit(10)
        ->get();

        return response()->json(['customers' => $customers]);
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer moved to bin successfully');
    }

    public function bin()
    {
        $customers = Customer::onlyTrashed()->latest()->paginate(10);
        return view('admin.customers.bin', compact('customers'));
    }

    public function restore($id)
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $customer->restore();
        return redirect()->route('admin.customers.bin')
            ->with('success', 'Customer restored successfully');
    }

    public function forceDelete($id)
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        
        // Delete ID Proof if exists
        if ($customer->id_proof && Storage::disk('local')->exists('id-proofs/' . $customer->id_proof)) {
            Storage::disk('local')->delete('id-proofs/' . $customer->id_proof);
        }

        // Delete profile picture if exists
        if ($customer->profile_picture && Storage::disk('local')->exists('customer-profiles/' . $customer->profile_picture)) {
            Storage::disk('local')->delete('customer-profiles/' . $customer->profile_picture);
        }

        $customer->forceDelete();
        return redirect()->route('admin.customers.bin')
            ->with('success', 'Customer permanently deleted successfully');
    }
} 