<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** Super admins only. */
class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', ['staff' => User::with('roles')->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.staff.form', ['user' => new User, 'role' => StaffRole::Gatekeeper->value]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $this->save(new User, $request);

        return $this->toRoute('admin.staff.index')->with('status', 'Account added. Give them their password in person.');
    }

    public function edit(User $user): View
    {
        return view('admin.staff.form', ['user' => $user, 'role' => $user->roles->first()?->name]);
    }

    public function update(StaffRequest $request, User $user): RedirectResponse
    {
        $this->save($user, $request);

        return $this->toRoute('admin.staff.index')->with('status', 'Account saved.');
    }

    private function save(User $user, StaffRequest $request): void
    {
        DB::transaction(function () use ($user, $request) {
            $user->forceFill($request->safe()->only('name', 'email', 'gate_name'));
            $self = $user->is($request->user());
            $before = $user->exists ? $user->roles->first()?->name : null;

            // Nobody can lock themselves out, so there is always a super admin.
            if (! $self) {
                $user->is_active = $request->boolean('is_active');
            }

            if ($password = $request->validated('password')) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
            }

            $role = $self ? $before : $request->validated('role');

            // A PIN belongs to an admin. It doesn't survive losing the role.
            if ($role === StaffRole::Gatekeeper->value) {
                $user->override_pin = null;
            }

            $user->save();

            if ($role !== $before) {
                $user->syncRoles(Role::findOrCreate($role));
                activity()->performedOn($user)->log('Role set to '.StaffRole::from($role)->label());
            }

            // A new password or a switched-off account signs them out everywhere.
            if (! $self && ($password || ! $user->is_active) && config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });
    }
}
