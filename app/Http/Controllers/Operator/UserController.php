<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public const ROLES = ['operator_admin', 'branch_manager', 'agent'];

    public function index(Request $request): View
    {
        $users = User::query()
            ->where('operator_id', $request->user()->operator_id)
            ->with(['roles', 'branch'])
            ->orderBy('name')
            ->paginate(15);

        return view('operator.users.index', compact('users'));
    }

    public function create(Request $request): View
    {
        $operatorId = (int) $request->user()->operator_id;

        return view('operator.users.create', [
            'roles' => self::ROLES,
            'branches' => Branch::query()->where('operator_id', $operatorId)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $operatorId = (int) $request->user()->operator_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(self::ROLES)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'employee_no' => ['nullable', 'required_if:role,agent', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (! empty($data['branch_id'])) {
            $branch = Branch::query()->find($data['branch_id']);
            if ($branch === null || $branch->operator_id !== $operatorId) {
                return back()->withErrors(['branch_id' => 'The selected branch does not belong to your operator.'])->withInput();
            }
        }

        $user = DB::transaction(function () use ($data, $operatorId) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'operator_id' => $operatorId,
                'branch_id' => $data['branch_id'] ?? null,
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $role = Role::query()->where('name', $data['role'])->firstOrFail();
            $user->roles()->sync([$role->id]);

            if ($data['role'] === 'agent') {
                $user->agent()->create([
                    'operator_id' => $operatorId,
                    'branch_id' => $data['branch_id'] ?? null,
                    'employee_no' => $data['employee_no'],
                    'status' => 'active',
                ]);
            }

            return $user;
        });

        $audit->log('user.created', $user, ['operator_id' => $operatorId, 'role' => $data['role']]);

        return redirect()->route('operator.users.index')->with('status', 'User '.$user->name.' created with role '.$data['role'].'.');
    }
}
