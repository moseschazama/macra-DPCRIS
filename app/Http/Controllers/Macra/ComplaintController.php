<?php

namespace App\Http\Controllers\Macra;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\EvidenceFile;
use App\Models\Operator;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $query = Complaint::query()->with(['operator', 'parcel']);

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }
        if (($operatorId = $request->query('operator_id')) !== null && $operatorId !== '') {
            $query->where('operator_id', (int) $operatorId);
        }
        if (($category = (string) $request->query('category', '')) !== '') {
            $query->where('category', $category);
        }

        $complaints = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $operators = Operator::query()->orderBy('name')->get();

        return view('macra.complaints.index', compact('complaints', 'operators'));
    }

    public function show(Complaint $complaint): View
    {
        $complaint->load(['operator', 'parcel', 'events.user', 'evidenceFiles', 'assignedTo', 'complainantCustomer']);

        return view('macra.complaints.show', [
            'complaint' => $complaint,
            'statuses' => ComplaintStatus::cases(),
        ]);
    }

    public function downloadEvidence(EvidenceFile $evidence): StreamedResponse
    {
        abort_unless($evidence->complaint_id !== null, 404);
        abort_unless(Storage::disk($evidence->disk)->exists($evidence->path), 404);

        return Storage::disk($evidence->disk)->download(
            $evidence->path,
            $evidence->original_name,
            ['Content-Type' => $evidence->mime],
        );
    }

    public function respond(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        $complaints->respond($complaint, $request->user(), $data['body']);

        return redirect()->route('macra.complaints.show', $complaint)->with('status', 'Response recorded and sent to the complainant.');
    }

    public function updateStatus(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(ComplaintStatus::values())],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $complaints->updateStatus($complaint, $request->user(), $data['status'], $data['note'] ?? null);

        return redirect()->route('macra.complaints.show', $complaint)->with('status', 'Complaint status updated.');
    }
}
