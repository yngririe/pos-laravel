<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Creates a superadmin from the command line, so there is no public sign-up page for it.
 * Run `php artisan migrate` first.
 */
class MakeSuperadmin extends Command
{
    protected $signature = 'pos:make-superadmin
                            {username? : Login username}
                            {--name= : Full name}
                            {--email= : Email address}';

    protected $description = 'Create a superadmin account (manages every branch and account)';

    public function handle(): int
    {
        if (!Branch::tableExists() || !Business::schemaReady() || !$this->roleSupportsSuperadmin()) {
            $this->error('The database is not ready. Run "php artisan migrate" first.');
            return self::FAILURE;
        }

        $username = trim((string) ($this->argument('username') ?: $this->ask('Username')));
        if ($username === '' || preg_match('/\s/', $username) || strlen($username) > 50) {
            $this->error('The username is required, up to 50 characters, with no spaces.');
            return self::FAILURE;
        }
        if (User::where('username', $username)->exists()) {
            $this->error('That username is already taken.');
            return self::FAILURE;
        }

        $name  = trim((string) ($this->option('name') ?: $this->ask('Full name', 'Superadmin')));
        $email = trim((string) ($this->option('email') ?: $this->ask('Email address')));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A full name and a valid email address are required.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Password');
        $confirm  = (string) $this->secret('Confirm password');
        if ($error = Pos::passwordError($password, $confirm)) {
            $this->error($error);
            return self::FAILURE;
        }

        User::create([
            'full_name'   => $name,
            'username'    => $username,
            'email'       => $email,
            'password'    => $password,
            'role'        => 'superadmin',
            'status'      => 'active',
            'branch_id'   => null,
            'branch_name' => '',
        ]);

        $this->info("Superadmin \"{$username}\" created. Sign in at the normal login page.");
        return self::SUCCESS;
    }

    /** True once the users.role enum accepts 'superadmin' and 'owner' (migrations 2026_12_09_000002, 2026_12_10_000002). */
    private function roleSupportsSuperadmin(): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return true;
        }
        $col = DB::selectOne("SHOW COLUMNS FROM users LIKE 'role'");
        $type = (string) ($col->Type ?? '');
        return $col && str_contains($type, 'superadmin') && str_contains($type, 'owner');
    }
}
