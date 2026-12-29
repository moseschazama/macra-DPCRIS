<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\Notification;
use App\Models\Parcel;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PiiHasher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function __construct(
        private readonly PiiHasher $pii,
        private readonly AuditLogger $audit,
    ) {}

    public function showRegister(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('customer.dashboard')
            : view('auth.customer-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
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
            'phone_enc' => $this->pii->encrypt($data['phone']),
            'phone_hash' => $this->pii->hashPhone($data['phone']),
            'email_enc' => $this->pii->encrypt($data['email']),
            'email_hash' => $this->pii->hashEmail($data['email']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->audit->log('customer.registered', $customer, ['email' => $data['email']], $user->id, 'user', $user->name);

        return redirect()->route('customer.dashboard')->with('status', 'Account created.');
    }

    public function dashboard(Request $request): View
    {
        $customer = $request->user()->customer;
        abort_if($customer === null, 403);

        $phoneHash = $customer->phone_hash;
        $emailHash = $customer->email_hash;

        $parcels = Parcel::query()
            ->where(function ($query) use ($phoneHash, $emailHash) {
                $query->where('sender_phone_hash', $phoneHash)
                    ->orWhere('receiver_phone_hash', $phoneHash);
                if ($emailHash !== null) {
                    $query->orWhere('sender_email_hash', $emailHash)
                        ->orWhere('receiver_email_hash', $emailHash);
                }
            })
            ->with(['originDistrict', 'destinationDistrict', 'lastEvent'])
            ->orderByDesc('registered_at')
            ->get();

        $complaints = Complaint::query()
            ->where('complainant_customer_id', $customer->id)
            ->with(['parcel', 'operator'])
            ->orderByDesc('created_at')
            ->get();

        return view('customer.dashboard', [
            'customer' => $customer,
            'parcels' => $parcels,
            'complaints' => $complaints,
        ]);
    }

    public function messages(Request $request): View
    {
        $customer = $request->user()->customer;
        abort_if($customer === null, 403);

        $messages = Notification::query()
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere('recipient_hash', $customer->phone_hash)
                    ->when($customer->email_hash !== null, function ($query) use ($customer) {
                        $query->orWhere('recipient_hash', $customer->email_hash);
                    });
            })
            ->with(['parcel'])
            ->orderByDesc('queued_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('customer.messages', [
            'customer' => $customer,
            'messages' => $messages,
        ]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $customer = $user->customer;
        abort_if($customer === null, 403);

        return view('customer.profile', [
            'user' => $user,
            'customer' => $customer,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customer = $user->customer;
        abort_if($customer === null, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
        ]);

        $user->forceFill([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
        ])->save();

        $customer->forceFill([
            'name' => $data['name'],
            'phone_enc' => $this->pii->encrypt($data['phone']),
            'phone_hash' => $this->pii->hashPhone($data['phone']),
            'email_enc' => $this->pii->encrypt($data['email']),
            'email_hash' => $this->pii->hashEmail($data['email']),
            'name' => $data['name'],
        ])->save();

        $this->audit->log('customer.profile_updated', $customer, [
            'name' => $data['name'],
            'email' => $data['email'],
        ], $user->id, 'user', $user->name);

        return redirect()->route('customer.profile')->with('status', 'Profile updated.');
    }

    public function addresses(Request $request): View
    {
        $customer = $request->user()->customer;
        abort_if($customer === null, 403);

        return view('customer.addresses', [
            'customer' => $customer,
            'addresses' => $customer->addresses()->with('district')->get(),
            'districts' => District::query()->orderBy('name')->get(),
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $customer = $request->user()->customer;
        abort_if($customer === null, 403);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'address_line' => ['required', 'string', 'max:255'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            $customer->addresses()->update(['is_default' => false]);
        }

        CustomerAddress::query()->create([
            'customer_id' => $customer->id,
            ...$data,
            'is_default' => $request->boolean('is_default'),
        ]);

        $this->audit->log('customer.address_created', $customer, ['label' => $data['label']], $request->user()->id, 'user', $request->user()->name);

        return redirect()->route('customer.addresses')->with('status', 'Delivery address added.');
    }

    public function deleteAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        $customer = $request->user()->customer;
        abort_if($customer === null || $address->customer_id !== $customer->id, 404);

        $address->delete();

        return redirect()->route('customer.addresses')->with('status', 'Address removed.');
    }
}
