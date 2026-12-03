<?php

namespace App\Console\Commands;

use App\Exceptions\ConflictException;
use App\Services\StaffService;
use App\Support\UserRules;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin {--name=} {--email=}';

    protected $description = 'Create the first Super Admin account';

    public function handle(StaffService $staff): int
    {
        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        // فحص بدري عشان منسألش على بيانات وبعدين نرفض
        if ($staff->superAdminExists()) {
            $this->error('A Super Admin already exists.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?: $this->ask('Name'),
            'email' => $this->option('email') ?: $this->ask('Email'),
            'password' => $this->secret('Password'),
        ];

        $validator = Validator::make($data, [
            'name' => UserRules::name(),
            'email' => UserRules::email(),
            'password' => UserRules::password(),
        ]);

        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn ($message) => $this->error($message));

            return self::FAILURE;
        }

        try {
            $staff->createSuperAdmin($data);
        } catch (ConflictException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Super Admin created.');

        return self::SUCCESS;
    }
}
