@php($self = $user->is(auth()->user()))
<x-layouts.admin :title="$user->exists ? 'Edit '.$user->name : 'Add account'">
    <form method="POST" action="{{ $user->exists ? $event->route('admin.staff.update', $user) : $event->route('admin.staff.store') }}" class="max-w-xl space-y-6">
        @csrf
        @if ($user->exists) @method('PATCH') @endif
        <x-field name="name" label="Name" :value="$user->name" required autocomplete="off" />
        <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="off" />
        @if ($self)
            <input type="hidden" name="role" value="{{ $role }}">
            <p class="text-sm text-midnight-600">You can't change your own role or switch yourself off.</p>
        @else
            <x-admin.select name="role" label="Role" :value="$role" :options="['gatekeeper' => 'Gatekeeper: the gate only', 'admin' => 'Admin: everything except staff', 'super_admin' => 'Super admin: everything']" />
        @endif
        <x-field name="gate_name" label="Gate, such as Main Entrance" :value="$user->exists ? $user->gate_name : null" maxlength="60" />
        <x-field name="password" :label="$user->exists ? 'New password (leave blank to keep the current one)' : 'Password, at least 10 letters and numbers'" type="password" :required="! $user->exists" autocomplete="new-password" />
        @unless ($self)
            <x-admin.check name="is_active" label="Can sign in" :checked="$user->is_active" />
        @endunless
        <button class="btn btn-gold">Save</button>
    </form>
</x-layouts.admin>
