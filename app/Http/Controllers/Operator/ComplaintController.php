<?php

namespace App\Http\Controllers\Operator;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\EvidenceFile;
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
        $operatorId = (int) $request->user()->operator_id;

        $query = Complaint::query()->where('operator_id', $operatorId)->with('parcel');

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }

        $complaints = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('operator.complaints.index', compact('complaints'));
    }

    public function show(Request $request, Complaint $complaint): View
    {
        abort_unless($complaint->operator_id === (int) $request->user()->operator_id, 404);

        $complaint->load(['parcel', 'events.user', 'evidenceFiles', 'assignedTo']);

        return view('operator.complaints.show', [
            'complaint' => $complaint,
            'statuses' => ComplaintStatus::cases(),
        ]);
    }

    public function downloadEvidence(Request $request, EvidenceFile $evidence): StreamedResponse
    {
        abort_unless($evidence->complaint_id !== null, 404);
        abort_unless($evidence->complaint->operator_id === (int) $request->user()->operator_id, 404);
        abort_unless(Storage::disk($evidence->disk)->exists($evidence->path), 404);

        return Storage::disk($evidence->disk)->download(
            $evidence->path,
            $evidence->original_name,
            ['Content-Type' => $evidence->mime],
        );
    }

    public function respond(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        abort_unless($complaint->operator_id === (int) $request->user()->operator_id, 404);

        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        $complaints->respond($complaint, $request->user(), $data['body']);

        return redirect()->route('operator.complaints.show', $complaint)->with('status', 'Response sent to the complainant.');
    }

    public function updateStatus(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        abort_unless($complaint->operator_id === (int) $request->user()->operator_id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(ComplaintStatus::cases(), 'value'))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $complaints->updateStatus($complaint, $request->user(), $data['status'], $data['note'] ?? null);

        return redirect()->route('operator.complaints.show', $complaint)->with('status', 'Complaint status updated.');
    }
}
