<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentDevice;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PiiHasher;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request, TotpService $totp, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'device_uuid' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'max:40'],
            'totp_code' => ['nullable', 'digits:6'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid email or password.']]);
        }

        if ($user->status !== 'active') {
            return response()->json(['error' => 'account_inactive', 'message' => 'This account is not active.'], 403);
        }

        if ($user->isMacra()) {
            if ($user->mfa_confirmed_at === null || $user->mfa_secret === null) {
                return response()->json([
                    'error' => 'mfa_setup_required',
                    'message' => 'Set up and confirm MFA in the web portal before using the API.',
                ], 403);
            }

            $code = $data['totp_code'] ?? null;
            if ($code === null) {
                return response()->json([
                    'error' => 'mfa_required',
                    'message' => 'totp_code is required for MACRA accounts.',
                ], 401);
            }

            $step = $totp->verify((string) $user->mfa_secret, $code, $user->mfa_last_used_step);
            if ($step === null) {
                throw ValidationException::withMessages(['totp_code' => ['The authentication code is invalid, expired or already used.']]);
            }

            $user->forceFill(['mfa_last_used_step' => $step])->save();
        }

        $abilities = [$user->primaryRole()?->value ?? 'consumer'];
        $agent = null;
        $device = null;

        if ($user->isAgent()) {
            $agent = $user->agent()->first();

            if ($agent === null || $agent->status !== 'active') {
                return response()->json(['error' => 'agent_inactive', 'message' => 'Your field agent profile is not active.'], 403);
            }

            $deviceUuid = $data['device_uuid'] ?? ('web-'.Str::lower(Str::random(12)));
            $existing = AgentDevice::query()
                ->where('agent_id', $agent->id)
                ->where('device_uuid', $deviceUuid)
                ->first();

            if ($existing !== null && $existing->isRevoked()) {
                return response()->json([
                    'error' => 'device_revoked',
                    'message' => 'This device has been revoked by your operator. Contact your administrator.',
                ], 403);
            }

            $device = AgentDevice::query()->updateOrCreate(
                ['agent_id' => $agent->id, 'device_uuid' => $deviceUuid],
                [
                    'platform' => $data['platform'] ?? null,
                    'label' => $data['device_name'] ?? null,
                    'last_seen_at' => now(),
                ],
            );

            $abilities = ['agent'];
        }

        $token = $user->createToken($data['device_name'] ?? 'dpcris-api', $abilities, now()->addDays(14));
        $user->forceFill(['last_login_at' => now()])->save();

        $audit->log('api.login', $user, [
            'abilities' => $abilities,
            'device_uuid' => $device?->device_uuid,
        ], $user->id, 'user', $user->name);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name')->values(),
            ],
            'agent' => $agent !== null ? [
                'id' => $agent->id,
                'operator_id' => $agent->operator_id,
                'branch_id' => $agent->branch_id,
                'employee_no' => $agent->employee_no,
            ] : null,
            'device' => $device !== null ? ['uuid' => $device->device_uuid] : null,
        ]);
    }

    /**
     * Consumer self-registration from the mobile application.
     *
     * Only the consumer role can be created here. Courier agent accounts are
     * issued by an operator administrator, so the app can never mint an agent
     * identity through this endpoint.
     */
    public function register(Request $request, PiiHasher $pii, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
        ]);
        $user->roles()->sync([Role::query()->where('name', 'consumer')->firstOrFail()->id]);

        $customer = Customer::query()->create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'phone_enc' => $pii->encrypt($data['phone']),
            'phone_hash' => $pii->hashPhone($data['phone']),
            'email_enc' => $pii->encrypt($data['email']),
            'email_hash' => $pii->hashEmail($data['email']),
        ]);

        $token = $user->createToken($data['device_name'] ?? 'dpcris-api', ['consumer'], now()->addDays(14));
        $user->forceFill(['last_login_at' => now()])->save();

        $audit->log('api.register', $customer, ['email' => $data['email']], $user->id, 'user', $user->name);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => ['consumer'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->roles->pluck('name')->values(),
            ],
            'agent' => null,
            'device' => null,
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $agent = $user->agent()->with(['operator', 'branch'])->first();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name')->values(),
                'operator_id' => $user->operator_id,
                'branch_id' => $user->branch_id,
            ],
            'abilities' => $request->user()->currentAccessToken()?->abilities ?? [],
            'agent' => $agent !== null ? [
                'id' => $agent->id,
                'employee_no' => $agent->employee_no,
                'operator' => $agent->operator?->only(['id', 'name', 'short_code']),
                'branch' => $agent->branch?->only(['id', 'name', 'code']),
            ] : null,
        ]);
    }

    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        $audit->log('api.logout', $user, [], $user->id, 'user', $user->name);

        return response()->json(['message' => 'Token revoked.']);
    }
}
