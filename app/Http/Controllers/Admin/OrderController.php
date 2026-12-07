<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $month = $request->query('month');
        $year = $request->query('year');

        $query = Subscription::with(['customer', 'plan']);

        if ($status === 'active') {
            $query->where('status', 'active');
        } elseif ($status === 'inactive') {
            $query->where('status', '!=', 'active')
                ->whereDoesntHave('customer.subscriptions', function ($activeSubscriptionQuery) {
                    $activeSubscriptionQuery
                        ->where('status', 'active')
                        ->where('end_date', '>', now());
                });
        }

        if (!empty($month)) {
            $query->whereMonth('created_at', (int) $month);
        }

        if (!empty($year)) {
            $query->whereYear('created_at', (int) $year);
        }

        if ($request->query('export') === 'csv') {
            $ordersForExport = (clone $query)->latest()->get();
            $filenameStatus = $status ?: 'all';
            $filename = 'orders_' . $filenameStatus . '_' . now()->format('Ymd_His') . '.csv';

            return response()->streamDownload(function () use ($ordersForExport) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Customer', 'Plan', 'Status', 'Payment Status', 'Start Date', 'End Date', 'Created At']);

                foreach ($ordersForExport as $order) {
                    fputcsv($handle, [
                        optional($order->customer)->name ?? 'N/A',
                        optional($order->plan)->name ?? 'N/A',
                        $order->status,
                        $order->payment_status,
                        optional($order->start_date)?->format('Y-m-d H:i:s') ?? '-',
                        optional($order->end_date)?->format('Y-m-d H:i:s') ?? '-',
                        optional($order->created_at)?->format('Y-m-d H:i:s') ?? '-',
                    ]);
                }

                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv',
            ]);
        }

        $filteredOrdersCount = (clone $query)->count();

        $orders = $query->latest()->paginate(10)->withQueryString();
        $availableYears = Subscription::query()
            ->selectRaw('YEAR(created_at) as year')
            ->whereNotNull('created_at')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->values();
            
        return view('admin.orders.index', [
            'orders' => $orders,
            'statusFilter' => $status,
            'monthFilter' => $month,
            'yearFilter' => $year,
            'availableYears' => $availableYears,
            'filteredOrdersCount' => $filteredOrdersCount,
        ]);
    }

    public function show(Request $request, Subscription $order)
    {
        $order->load(['customer', 'plan']);

        $backUrl = $request->query('back');

        if (!$backUrl || !str_starts_with($backUrl, url('/admin/orders'))) {
            $backUrl = route('admin.orders.index');
        }

        return view('admin.orders.show', compact('order', 'backUrl'));
    }

    public function update(Request $request, Subscription $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,active,expired,cancelled',
            'payment_status' => 'required|in:pending,completed,failed',
        ]);

        $order->update($validated);

        if ($validated['status'] === 'active' && $order->start_date === null) {
            $order->update([
                'start_date' => now(),
                'end_date' => now()->addDays($order->plan->duration_days),
            ]);
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Order updated successfully');
    }
} 