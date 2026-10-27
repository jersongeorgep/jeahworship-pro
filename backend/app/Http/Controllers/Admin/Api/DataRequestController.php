<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\DataRequest;
use App\Services\Member\DataRightsService;
use App\Services\Member\MemberAuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The data principal rights queue (DPDP S.11 access, S.12 correction and
 * erasure, S.13 grievance).
 */
class DataRequestController extends Controller
{
    public function __construct(
        private readonly DataRightsService $rights,
        private readonly MemberAuditService $audit,
    ) {}

    /**
     * GET /admin/v1/data-requests
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => 'nullable|string|in:access,correction,erasure,grievance,consent_withdrawal',
            'status' => 'nullable|string|in:pending,in_progress,completed,rejected',
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = DataRequest::query()
            ->with('user:id,name,email,mobile')
            ->when($filters['type'] ?? '', fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? '', fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? '', function ($q, $search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'in_progress' THEN 1 ELSE 2 END")
            ->orderByDesc('id');

        $paginator = $query->paginate(
            (int) ($filters['per_page'] ?? config('admin.per_page.default', 15))
        );

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (DataRequest $dataRequest) => $this->present($dataRequest))
        );

        return response()->json($paginator);
    }

    /**
     * GET /admin/v1/data-requests/{id}
     */
    public function show(Request $request, int $id)
    {
        $dataRequest = DataRequest::query()
            ->with(['user:id,name,email,mobile,member_status', 'handler:id,name'])
            ->findOrFail($id);

        $payload = $this->present($dataRequest);

        // An access request is answered with the member's data snapshot.
        if ($dataRequest->type === DataRequest::TYPE_ACCESS && $dataRequest->user) {
            $payload['export'] = $this->rights->export($dataRequest->user);
        }

        return response()->json($payload);
    }

    /**
     * PUT /admin/v1/data-requests/{id} — resolve or reject a request.
     */
    public function update(Request $request, int $id)
    {
        $dataRequest = DataRequest::query()->with('user')->findOrFail($id);

        $data = $request->validate([
            'status' => 'required|string|in:in_progress,completed,rejected',
            'response' => 'required|string|max:2000',
        ]);

        if ($dataRequest->status === DataRequest::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'status' => 'This request has already been closed.',
            ]);
        }

        $dataRequest->forceFill([
            'status' => $data['status'],
            'response' => $data['response'],
            'handled_by' => $request->user()->id,
            'resolved_at' => in_array($data['status'], [DataRequest::STATUS_COMPLETED, DataRequest::STATUS_REJECTED], true)
                ? now()
                : null,
        ])->save();

        $this->audit->log('data_request_resolved', $dataRequest->user, $request->user(), "Data request [{$dataRequest->type}] marked as {$data['status']}.", [
            'data_request_id' => $dataRequest->id,
            'status' => $data['status'],
        ]);

        return response()->json([
            'message' => 'Data request updated successfully.',
            'request' => $this->present($dataRequest->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(DataRequest $dataRequest): array
    {
        return [
            'id' => $dataRequest->id,
            'type' => $dataRequest->type,
            'status' => $dataRequest->status,
            'details' => $dataRequest->details,
            'payload' => $dataRequest->payload,
            'response' => $dataRequest->response,
            'handled_by' => $dataRequest->handler?->name,
            'member' => $dataRequest->user ? [
                'id' => $dataRequest->user->id,
                'name' => $dataRequest->user->name,
                'email' => $dataRequest->user->email,
                'mobile' => $dataRequest->user->mobile,
                'member_status' => $dataRequest->user->member_status,
            ] : null,
            'requested_at' => $dataRequest->requested_at?->toIso8601String(),
            'resolved_at' => $dataRequest->resolved_at?->toIso8601String(),
            'created_at' => $dataRequest->created_at?->toIso8601String(),
        ];
    }
}
