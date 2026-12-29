<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Operator;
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
    public const ROLES = ['macra_admin', 'macra_officer', 'operator_admin', 'branch_manager'];

    public function index(Request $request): View
    {
        $query = User::query()->with(['roles', 'operator']);

        if (($role = (string) $request->query('role', '')) !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('macra.users.index', compact('users', 'role'));
    }

    public function create(): View
    {
        return view('macra.users.create', [
            'roles' => self::ROLES,
            'operators' => Operator::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(self::ROLES)],
            'operator_id' => ['nullable', 'required_if:role,operator_admin,branch_manager', 'integer', 'exists:operators,id'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $operatorScoped = in_array($data['role'], ['operator_admin', 'branch_manager'], true);

        $user = DB::transaction(function () use ($data, $operatorScoped) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'operator_id' => $operatorScoped ? (int) $data['operator_id'] : null,
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $role = Role::query()->where('name', $data['role'])->firstOrFail();
            $user->roles()->sync([$role->id]);

            return $user;
        });

        $audit->log('user.created', $user, ['role' => $data['role'], 'operator_id' => $user->operator_id]);

        return redirect()->route('macra.users.index')->with('status', 'User '.$user->name.' created.');
    }
}
