<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $perPage = max(1, min(100, (int) $request->get('per_page', 15)));
        $paginated = $query
            ->with('user:id,name,email,mobile')
            ->orderByDesc('donated_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $completedBase = Donation::where('status', 'completed');

        $summary = [
            'total_amount' => (float) (clone $completedBase)->sum('amount'),
            'month_amount' => (float) (clone $completedBase)
                ->where('donated_at', '>=', now()->subDays(30))
                ->sum('amount'),
            'total_count' => Donation::count(),
            'completed_count' => (clone $completedBase)->count(),
            'unique_donors' => (int) Donation::distinct()->count('user_id'),
            'purposes' => Donation::select('purpose')
                ->distinct()
                ->orderBy('purpose')
                ->pluck('purpose')
                ->values(),
        ];

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'summary' => $summary,
        ]);
    }

    public function show(string $id)
    {
        $donation = Donation::with('user:id,name,email,mobile')->findOrFail($id);

        return response()->json(['data' => $donation]);
    }

    public function updateStatus(Request $request, string $id)
    {
        $donation = Donation::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:completed,pending,refunded,failed',
        ]);

        $donation->update(['status' => $validated['status']]);

        return response()->json([
            'message' => 'Donation status updated.',
            'data' => $donation->fresh('user:id,name,email,mobile'),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)
            ->orderByDesc('donated_at')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        $filename = 'donations-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Receipt Number',
                'Donor Name',
                'Email',
                'Phone',
                'Purpose',
                'Amount',
                'Currency',
                'Payment Method',
                'Transaction Ref',
                'Status',
                'Notes',
                'Donated At',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->receipt_number,
                    $row->donor_name,
                    $row->donor_email,
                    $row->donor_phone,
                    $row->purpose,
                    $row->amount,
                    $row->currency,
                    $row->payment_method,
                    $row->payment_reference,
                    $row->status,
                    $row->notes,
                    $row->donated_at?->toDateTimeString(),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        return Donation::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim((string) $request->search);
                $q->where(function ($inner) use ($term) {
                    $inner->where('receipt_number', 'like', "%{$term}%")
                        ->orWhere('donor_name', 'like', "%{$term}%")
                        ->orWhere('donor_email', 'like', "%{$term}%")
                        ->orWhere('donor_phone', 'like', "%{$term}%")
                        ->orWhere('payment_reference', 'like', "%{$term}%")
                        ->orWhere('gateway_order_id', 'like', "%{$term}%")
                        ->orWhere('gateway_payment_id', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('purpose'), fn ($q) => $q->where('purpose', $request->purpose))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method));
    }
}
