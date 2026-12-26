<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAdminAccess extends Command
{
    protected $signature = 'app:grant-admin {email : The email of an existing ITPath account}';

    protected $description = 'Grant administrator access to an existing ITPath account';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No account found with that email. Register an account first.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info('Administrator access granted to '.$user->email.'.');

        return self::SUCCESS;
    }
}
