<x-layouts.admin title="Staff">
    <x-slot:actions><a href="{{ $event->route('admin.staff.create') }}" class="btn btn-gold">Add account</a></x-slot:actions>
    <x-admin.table :headings="['Name', 'Email', 'Role', 'Gate', 'Gate PIN', '']" :rows="$staff">
        @foreach ($staff as $user)
            @php($role = App\Enums\StaffRole::tryFrom($user->roles->first()?->name ?? ''))
            <tr @class(['opacity-60' => ! $user->is_active])>
                <td class="font-semibold">{{ $user->name }}{{ $user->is_active ? '' : ' (switched off)' }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $role?->label() ?? 'None' }}</td>
                <td>{{ $user->gate_name }}</td>
                <td>{{ $role === App\Enums\StaffRole::Gatekeeper ? '' : ($user->override_pin ? 'Set' : 'Not set') }}</td>
                <td><a href="{{ $event->route('admin.staff.edit', $user) }}" class="underline underline-offset-4">Edit<span class="sr-only"> {{ $user->name }}</span></a></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
