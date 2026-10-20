<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class BackOfficeProfileUserCreator
{
    /**
     * @param  array{name: string, email: string}  $data
     */
    public function createAdvertiserUser(array $data): string
    {
        return $this->createUser($data, 'advertiser', 'advertiser_user');
    }

    /**
     * @param  array{name: string, email: string}  $data
     */
    public function createCourierUser(array $data): string
    {
        return $this->createUser($data, 'delivery', 'delivery_user');
    }

    /**
     * @param  array{name: string, email: string}  $data
     *
     * @throws ValidationException
     */
    private function createUser(array $data, string $accountType, string $roleName): string
    {
        return DB::transaction(function () use ($accountType, $data, $roleName): string {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::password()),
                'account_type' => $accountType,
                'status' => 'pending',
                'must_change_password' => true,
            ]);

            Role::findOrCreate($roleName, 'web');
            $user->assignRole($roleName);

            $status = Password::sendResetLink(['email' => $user->email]);

            if ($status !== Password::RESET_LINK_SENT) {
                Log::warning('Back-office profile user setup email failed', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'account_type' => $accountType,
                    'role' => $roleName,
                    'status' => $status,
                ]);

                throw ValidationException::withMessages([
                    'email' => __($status),
                ]);
            }

            return $user->id;
        });
    }
}
