<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\AgentDevice;
use App\Models\ApiClient;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Services\PiiHasher;
use App\Services\TotpService;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(TotpService $totp, PiiHasher $pii): void
    {
        $password = (string) config('dpcris.demo.password', 'Dpcris#2026');

        $macraAdmin = $this->user([
            'name' => 'Chimwemwe Nkhoma',
            'email' => 'macra.admin@dpcris.mw',
            'phone' => '+265991000100',
            'password' => $password,
            'operator_id' => null,
            'branch_id' => null,
            'status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ], 'macra_admin');

        $macraAdmin->forceFill([
            'mfa_secret' => $macraAdmin->mfa_secret ?? $totp->generateSecret(),
            'mfa_confirmed_at' => $macraAdmin->mfa_confirmed_at ?? now(),
        ])->save();

        $macraOfficer = $this->user([
            'name' => 'Limbani Moyo',
            'email' => 'macra.officer@dpcris.mw',
            'phone' => '+265991000101',
            'password' => $password,
            'operator_id' => null,
            'branch_id' => null,
            'status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ], 'macra_officer');

        $macraOfficer->forceFill([
            'mfa_secret' => $macraOfficer->mfa_secret ?? $totp->generateSecret(),
            'mfa_confirmed_at' => $macraOfficer->mfa_confirmed_at ?? now(),
        ])->save();

        $operatorAdmins = [
            ['operator' => 'MKC', 'name' => 'Kondwani Banda', 'email' => 'admin@mkc.mock', 'phone' => '+265991000201', 'branch' => 'MKC-LLW'],
            ['operator' => 'MLK', 'name' => 'Memory Phiri', 'email' => 'admin@mlk.mock', 'phone' => '+265991000202', 'branch' => 'MLK-LLW'],
            ['operator' => 'MFL', 'name' => 'Yamikani Tembo', 'email' => 'admin@mfl.mock', 'phone' => '+265991000203', 'branch' => 'MFL-BT'],
            ['operator' => 'MCD', 'name' => 'Priscilla Kachala', 'email' => 'admin@mcd.mock', 'phone' => '+265991000204', 'branch' => 'MCD-BT'],
        ];

        foreach ($operatorAdmins as $row) {
            $operator = Operator::query()->where('short_code', $row['operator'])->firstOrFail();
            $branch = Branch::query()->where('operator_id', $operator->id)->where('code', $row['branch'])->first();

            $this->user([
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'password' => $password,
                'operator_id' => $operator->id,
                'branch_id' => $branch?->id,
                'status' => 'active',
                'must_change_password' => false,
                'email_verified_at' => now(),
            ], 'operator_admin');
        }

        $mkc = Operator::query()->where('short_code', 'MKC')->firstOrFail();
        $mkcBranch = Branch::query()->where('operator_id', $mkc->id)->where('code', 'MKC-LLW')->first();

        $agentUser = $this->user([
            'name' => 'Peter Jere',
            'email' => 'agent@mkc.mock',
            'phone' => '+265992000301',
            'password' => $password,
            'operator_id' => $mkc->id,
            'branch_id' => $mkcBranch?->id,
            'status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ], 'agent');

        $agent = Agent::query()->updateOrCreate(
            ['user_id' => $agentUser->id],
            [
                'operator_id' => $mkc->id,
                'branch_id' => $mkcBranch?->id,
                'employee_no' => 'MKC-AGT-001',
                'status' => 'active',
            ],
        );

        AgentDevice::query()->updateOrCreate(
            ['agent_id' => $agent->id, 'device_uuid' => 'demo-device-mkc-001'],
            ['platform' => 'android', 'label' => 'MKC field tablet 01', 'last_seen_at' => now(), 'revoked_at' => null],
        );

        $consumer = $this->user([
            'name' => 'Chikondi Banda',
            'email' => 'consumer@demo.mock',
            'phone' => '+265991234567',
            'password' => $password,
            'operator_id' => null,
            'branch_id' => null,
            'status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ], 'consumer');

        Customer::query()->updateOrCreate(
            ['user_id' => $consumer->id],
            [
                'name' => $consumer->name,
                'phone_enc' => $pii->encrypt($consumer->phone),
                'phone_hash' => $pii->hashPhone($consumer->phone),
                'email_enc' => $pii->encrypt($consumer->email),
                'email_hash' => $pii->hashEmail($consumer->email),
                'phone_verified_at' => now(),
            ],
        );

        foreach (Operator::query()->orderBy('id')->get() as $operator) {
            $code = $operator->short_code;
            $secret = strtolower($code).'-demo-secret-2026';

            ApiClient::query()->updateOrCreate(
                ['key_id' => $code.'-KEY-001'],
                [
                    'operator_id' => $operator->id,
                    'name' => $code.' demo connector (MOCK)',
                    'secret_hash' => ApiClient::hashSecret($secret),
                    'scopes' => ['parcels.write', 'parcels.read', 'licence.read'],
                    'status' => 'active',
                    'rate_limit_per_minute' => 120,
                    'created_by' => $macraAdmin->id,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function user(array $attributes, string $roleName): User
    {
        $user = User::query()->updateOrCreate(['email' => $attributes['email']], $attributes);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
