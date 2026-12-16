<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Creates staff from the server: needed for the first super admin in production. */
class CreateStaff extends Command
{
    protected $signature = 'staff:create {--role=super_admin : super_admin, admin or gatekeeper} {--gate= : Name of their gate, such as "Main Entrance"}';

    protected $description = 'Create a staff account';

    public function handle(): int
    {
        $role = StaffRole::tryFrom($this->option('role'));

        if (! $role) {
            $this->error('Role must be one of: '.implode(', ', array_column(StaffRole::cases(), 'value')));

            return self::FAILURE;
        }

        $input = [
            'name' => text('Name', required: true),
            'email' => text('Email', required: true),
            'password' => password('Password', required: true),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->forceFill(['gate_name' => $this->option('gate') ?: null])->save();
        $user->assignRole(Role::findOrCreate($role->value));

        $this->info("{$role->label()} {$input['email']} created.");

        return self::SUCCESS;
    }
}
