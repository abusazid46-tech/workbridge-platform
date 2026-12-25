<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'workbridge:create-admin
        {--name= : Full name of the Super Admin}
        {--email= : Email address of the Super Admin}
        {--password= : Password (will prompt securely if omitted)}';

    protected $description = 'Create or promote a Super Admin user without hardcoded credentials';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Super Admin full name');
        $email = $this->option('email') ?: $this->ask('Super Admin email address');
        $password = $this->option('password') ?: $this->secret('Super Admin password (min 10 chars)');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:150'],
                'password' => ['required', 'string', 'min:10'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (! Role::where('name', Role::SUPER_ADMIN)->exists()) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
        }

        DB::transaction(function () use ($name, $email, $password) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                    'status' => User::STATUS_ACTIVE,
                    'approval_status' => 'approved',
                    'email_verified_at' => now(),
                ]
            );

            UserProfile::firstOrCreate(['user_id' => $user->id]);
            $user->assignRole(Role::SUPER_ADMIN);
        });

        $this->info("Super Admin account configured for {$email}.");

        return self::SUCCESS;
    }
}
