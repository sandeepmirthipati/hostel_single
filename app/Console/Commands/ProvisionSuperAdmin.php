<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProvisionSuperAdmin extends Command
{
    private const LOCK_TIMEOUT_SECONDS = 5;

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'shms:provision-super-admin';

    /**
     * The console command description.
     */
    protected $description = 'Securely provision the initial Super Admin account for ABC Student Hostel (SHMS)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->superAdminExists()) {
            $this->warn('Super Admin provisioning has already been completed.');
            $this->line('An active or registered Super Admin account already exists. Existing accounts are never overwritten.');

            return self::FAILURE;
        }

        $this->info('SHMS Initial Super Admin Provisioning');
        $this->line('Enter the details for the single-hostel Super Admin account.');

        $policy = app(SystemConfigurationService::class);
        $this->line('Password policy: ' . $policy->passwordPolicyHint());

        $name = trim((string) $this->ask('Full Name'));
        $email = Str::lower(trim((string) $this->ask('Email Address')));
        $password = (string) $this->secret('Password (minimum 8 characters with letters and numbers)');
        $passwordConfirmation = (string) $this->secret('Confirm Password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                $policy->passwordRule(),
            ],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $createdUser = $this->withProvisioningLock(function () use ($name, $email, $password): ?User {
                return DB::transaction(function () use ($name, $email, $password): ?User {
                    if ($this->superAdminExists()) {
                        return null;
                    }

                    return User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make($password),
                        'role' => User::ROLE_SUPER_ADMIN,
                        'is_active' => true,
                    ]);
                });
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (!$createdUser instanceof User) {
            $this->warn('Super Admin provisioning has already been completed.');
            $this->line('An existing Super Admin account was detected. No duplicate account was created.');

            return self::FAILURE;
        }

        Log::info('SHMS initial Super Admin account provisioned', [
            'user_id' => $createdUser->id,
            'role' => $createdUser->role,
        ]);

        $this->info('Super Admin account provisioned successfully.');
        $this->table(
            ['ID', 'Name', 'Email', 'Role', 'Status'],
            [[
                $createdUser->id,
                $createdUser->name,
                $createdUser->email,
                $createdUser->role,
                $createdUser->is_active ? 'Active' : 'Inactive',
            ]]
        );

        return self::SUCCESS;
    }

    /**
     * Serialize initial Super Admin creation at the database level on MySQL/MariaDB
     * using GET_LOCK/RELEASE_LOCK, because InnoDB gap locks on an empty
     * `role = 'super_admin'` index range do not block concurrent gap-lock acquisition.
     *
     * @template TReturn
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    protected function withProvisioningLock(callable $callback): mixed
    {
        $connection = $this->provisioningConnection();
        $driver = $connection->getDriverName();

        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return $callback();
        }

        $lockName = $this->advisoryLockName($connection);
        $result = $connection->selectOne('SELECT GET_LOCK(?, ?) AS lock_acquired', [
            $lockName,
            self::LOCK_TIMEOUT_SECONDS,
        ]);

        $acquired = (int) ($result->lock_acquired ?? 0) === 1;

        if (!$acquired) {
            throw new RuntimeException('Another Super Admin provisioning process is currently in progress. Please try again shortly.');
        }

        try {
            return $callback();
        } finally {
            try {
                $connection->selectOne('SELECT RELEASE_LOCK(?) AS lock_released', [$lockName]);
            } catch (Throwable) {
                // MySQL/MariaDB releases session-scoped advisory locks automatically if the connection closes.
            }
        }
    }

    protected function provisioningConnection(): ConnectionInterface
    {
        return DB::connection();
    }

    private function advisoryLockName(ConnectionInterface $connection): string
    {
        $databaseName = (string) ($connection->getDatabaseName() ?: 'shms_hostel');

        return 'shms_sa_provision_' . substr(sha1($databaseName), 0, 16);
    }

    private function superAdminExists(): bool
    {
        return User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->exists();
    }
}
