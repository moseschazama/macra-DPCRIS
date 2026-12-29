<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Branch;
use App\Models\District;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function index(Request $request): View
    {
        $operatorId = (int) $request->user()->operator_id;

        return view('operator.network.index', [
            'branches' => Branch::query()->where('operator_id', $operatorId)->with(['district', 'agents.user'])->orderBy('name')->get(),
            'agents' => Agent::query()->where('operator_id', $operatorId)->with(['branch', 'user'])->orderBy('employee_no')->get(),
            'districts' => District::query()->orderBy('name')->get(),
        ]);
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Branch::query()->create([
            'operator_id' => (int) $request->user()->operator_id,
            ...$data,
        ]);

        return redirect()->route('operator.network.index')->with('status', 'Branch or service point created.');
    }

    public function storeAgent(Request $request): RedirectResponse
    {
        $operatorId = (int) $request->user()->operator_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'employee_no' => ['required', 'string', 'max:40'],
            'branch_id' => ['required', 'integer'],
        ]);

        abort_unless(Branch::query()->where('operator_id', $operatorId)->where('id', $data['branch_id'])->exists(), 404);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'operator_id' => $operatorId,
            'branch_id' => $data['branch_id'],
            'status' => 'active',
        ]);
        $user->roles()->sync([Role::query()->where('name', 'agent')->firstOrFail()->id]);

        Agent::query()->create([
            'user_id' => $user->id,
            'operator_id' => $operatorId,
            'branch_id' => $data['branch_id'],
            'employee_no' => $data['employee_no'],
            'status' => 'active',
        ]);

        return redirect()->route('operator.network.index')->with('status', 'Field agent account created.');
    }
}
