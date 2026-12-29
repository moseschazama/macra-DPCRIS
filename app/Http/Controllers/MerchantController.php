<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Merchant;
use App\Models\MerchantShipment;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\PaymentTransaction;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Integrations\PaymentGateway;
use App\Services\ParcelRegistrationService;
use App\Services\PiiHasher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MerchantController extends Controller
{
    public function showRegister(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('merchant.dashboard')
            : view('merchant.register', ['operators' => Operator::query()->where('status', 'active')->orderBy('name')->get()]);
    }

    public function register(Request $request, PiiHasher $pii, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'registration_no' => ['nullable', 'string', 'max:80'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'contact_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'operator_id' => ['required', 'integer', 'exists:operators,id'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::query()->create([
            'name' => $data['business_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
        ]);
        $user->roles()->sync([Role::query()->where('name', 'merchant')->firstOrFail()->id]);

        $merchant = Merchant::query()->create([
            'user_id' => $user->id,
            'operator_id' => $data['operator_id'],
            'business_name' => $data['business_name'],
            'registration_no' => $data['registration_no'] ?? null,
            'contact_phone' => $data['contact_phone'],
            'contact_email' => $data['contact_email'],
            'status' => 'pending',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $audit->log('merchant.registered', $merchant, ['operator_id' => $merchant->operator_id], $user->id, 'user', $user->name);

        return redirect()->route('merchant.dashboard')->with('status', 'Merchant account submitted for operator activation.');
    }

    public function dashboard(Request $request): View
    {
        $merchant = $request->user()->merchant;
        abort_if($merchant === null, 403);
        $merchant->load(['operator', 'shipments.parcel']);

        return view('merchant.dashboard', compact('merchant'));
    }

    public function createShipment(Request $request): View
    {
        $merchant = $request->user()->merchant;
        abort_if($merchant === null, 403);

        return view('merchant.shipment-create', [
            'merchant' => $merchant,
            'districts' => District::query()->orderBy('name')->get(),
        ]);
    }

    public function storeShipment(Request $request, ParcelRegistrationService $registration): RedirectResponse
    {
        $merchant = $request->user()->merchant;
        abort_if($merchant === null, 403);
        abort_unless($merchant->status === 'active', 403, 'This merchant account is awaiting activation.');

        $data = $request->validate([
            'external_order_id' => ['required', 'string', 'max:80'],
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['required', 'string', 'max:40'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'receiver_phone' => ['required', 'string', 'max:40'],
            'origin_district_id' => ['required', 'integer', 'exists:districts,id'],
            'destination_district_id' => ['required', 'integer', 'exists:districts,id'],
            'service_type' => ['required', 'in:standard,express,freight,cross_border'],
            'weight_kg' => ['required', 'numeric', 'min:0.001', 'max:1000'],
            'declared_value_mwk' => ['nullable', 'numeric', 'min:0'],
        ]);

        $parcel = $registration->register([
            'operator_id' => $merchant->operator_id,
            'branch_id' => $merchant->operator->branches()->orderBy('id')->value('id'),
            ...$data,
        ], 'merchant', $request->user());

        MerchantShipment::query()->updateOrCreate(
            ['merchant_id' => $merchant->id, 'external_order_id' => $data['external_order_id']],
            ['parcel_id' => $parcel->id, 'status' => 'registered', 'payload' => $data],
        );

        return redirect()->route('merchant.dashboard')->with('status', 'Shipment registered as '.$parcel->tracking_no.'.');
    }

    public function createPayment(Request $request, PaymentGateway $payments): RedirectResponse
    {
        $merchant = $request->user()->merchant;
        abort_if($merchant === null, 403);

        $data = $request->validate([
            'parcel_id' => ['required', 'integer', 'exists:parcels,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'email' => ['nullable', 'email'],
        ]);

        $parcel = Parcel::query()
            ->where('id', $data['parcel_id'])
            ->where('operator_id', $merchant->operator_id)
            ->firstOrFail();

        $reference = 'DPCRIS-'.$parcel->tracking_no.'-'.strtoupper(Str::random(8));
        $charge = $payments->createCharge([
            'reference' => $reference,
            'amount' => (float) $data['amount'],
            'currency' => 'MWK',
            'email' => $data['email'] ?? $merchant->contact_email,
            'name' => $merchant->business_name,
            'phone' => $merchant->contact_phone,
            'callback_url' => route('merchant.dashboard'),
        ]);

        PaymentTransaction::query()->create([
            'public_id' => (string) Str::ulid(),
            'parcel_id' => $parcel->id,
            'merchant_id' => $merchant->id,
            'reference' => $reference,
            'provider_reference' => $charge['provider_reference'],
            'provider' => $charge['provider'],
            'amount_mwk' => (float) $data['amount'],
            'currency' => 'MWK',
            'status' => $charge['status'],
            'checkout_url' => $charge['checkout_url'],
        ]);

        return $charge['checkout_url']
            ? redirect()->away($charge['checkout_url'])
            : redirect()->route('merchant.dashboard')->with('status', 'Payment request created in simulated mode.');
    }
}
