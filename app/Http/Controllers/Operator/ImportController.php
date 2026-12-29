<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ImportRun;
use App\Services\CsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function index(Request $request): View
    {
        $runs = ImportRun::query()
            ->where('operator_id', $request->user()->operator_id)
            ->orderByDesc('id')
            ->paginate(15);

        return view('operator.imports.index', compact('runs'));
    }

    public function create(): View
    {
        return view('operator.imports.create', [
            'columns' => ['client_ref', 'service_type', 'weight_kg', 'sender_name', 'sender_phone', 'sender_email', 'receiver_name', 'receiver_phone', 'receiver_email', 'origin_district', 'destination_district', 'applied_tariff_mwk', 'declared_value_mwk', 'registered_at', 'sender_sms_consent', 'receiver_sms_consent', 'receiver_whatsapp_consent', 'receiver_email_consent'],
        ]);
    }

    public function store(Request $request, CsvImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ]);

        $file = $request->file('file');
        abort_if($file === null, 422);
        $content = (string) file_get_contents($file->getRealPath());

        $run = $importer->import(
            operator: $request->user()->operator,
            csvContent: $content,
            filename: $file->getClientOriginalName(),
            actor: $request->user(),
        );

        $message = match ($run->status) {
            'duplicate' => 'This file was already imported (duplicate of an earlier run).',
            'failed' => 'Import failed: '.($run->errors[0]['errors'][0] ?? 'invalid file.'),
            default => sprintf('Import finished: %d accepted, %d duplicates, %d rejected of %d rows.', $run->accepted_rows, $run->duplicate_rows, $run->rejected_rows, $run->total_rows),
        };

        return redirect()->route('operator.imports.show', $run)->with('status', $message);
    }

    public function show(Request $request, ImportRun $importRun): View
    {
        abort_unless($importRun->operator_id === (int) $request->user()->operator_id, 404);

        return view('operator.imports.show', compact('importRun'));
    }
}
