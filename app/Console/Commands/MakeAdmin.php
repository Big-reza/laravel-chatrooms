<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Email address of the existing account}';

    protected $description = 'Grant the admin role to an existing account';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No account exists with that email. Register it first.');

            return self::FAILURE;
        }
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $this->info("Admin role granted to {$user->email}.");

        return self::SUCCESS;
    }
}
