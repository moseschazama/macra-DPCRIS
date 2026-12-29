<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApiClientController extends Controller
{
    public const SCOPES = ['parcels.read', 'parcels.write', 'licence.read'];

    public function index(Request $request): View
    {
        $clients = ApiClient::query()
            ->where('operator_id', $request->user()->operator_id)
            ->orderByDesc('id')
            ->get();

        return view('operator.api_clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('operator.api_clients.create', ['scopes' => self::SCOPES]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['in:'.implode(',', self::SCOPES)],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:1', 'max:600'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $keyId = 'dpk_'.Str::lower(Str::random(20));
        $secret = 'dps_'.Str::random(40);

        $client = ApiClient::query()->create([
            'operator_id' => $request->user()->operator_id,
            'name' => $data['name'],
            'key_id' => $keyId,
            'secret_hash' => ApiClient::hashSecret($secret),
            'scopes' => array_values($data['scopes']),
            'status' => 'active',
            'rate_limit_per_minute' => (int) ($data['rate_limit_per_minute'] ?? 60),
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('api_client.created', $client, [
            'operator_id' => $client->operator_id,
            'key_id' => $client->key_id,
            'scopes' => $client->scopes,
        ]);

        return redirect()->route('operator.api-clients.index')
            ->with('status', 'API client created. Copy the secret now — it is shown only once.')
            ->with('api_client_credentials', ['key_id' => $keyId, 'secret' => $secret, 'client' => $client->name]);
    }

    public function revoke(Request $request, ApiClient $apiClient, AuditLogger $audit): RedirectResponse
    {
        abort_unless($apiClient->operator_id === (int) $request->user()->operator_id, 404);

        if ($apiClient->status !== 'revoked') {
            $apiClient->update(['status' => 'revoked']);
            $audit->log('api_client.revoked', $apiClient, ['key_id' => $apiClient->key_id]);
        }

        return redirect()->route('operator.api-clients.index')->with('status', 'API client revoked.');
    }
}
