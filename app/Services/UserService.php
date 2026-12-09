<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getAll(?string $search = null): Collection
    {
        return User::search($search)->latest('id')->get();
    }

    public function create(array $data): User
    {
        $khmerName = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $latinName = trim(($data['first_name_latin'] ?? '') . ' ' . ($data['last_name_latin'] ?? ''));
        $combinedName = $khmerName ?: $latinName;

        return User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'first_name_latin' => $data['first_name_latin'],
            'last_name_latin' => $data['last_name_latin'] ?? null,
            'name' => $combinedName,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }

    public function update(User $user, array $data): bool
    {
        $khmerName = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $latinName = trim(($data['first_name_latin'] ?? '') . ' ' . ($data['last_name_latin'] ?? ''));
        $combinedName = $khmerName ?: $latinName;

        $updateData = [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'first_name_latin' => $data['first_name_latin'],
            'last_name_latin' => $data['last_name_latin'] ?? null,
            'name' => $combinedName,
            'email' => $data['email'],
        ];

        if (!empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        return $user->update($updateData);
    }

    /**
     * Accounts are never deleted (that would erase submissions, quiz attempts and progress):
     * archiving signs the person out everywhere and stops future sign-ins.
     */
    public function archive(User $user, ?User $by = null): void
    {
        $old = $user->account_status;
        $user->archive();
        AuditLog::record('user.archived', $user, "Archived account {$user->email}", ['account_status' => $old], ['account_status' => User::ACCOUNT_ARCHIVED], $by);
    }

    public function restore(User $user, ?User $by = null): void
    {
        $old = $user->account_status;
        $user->activate();
        AuditLog::record('user.restored', $user, "Restored account {$user->email}", ['account_status' => $old], ['account_status' => User::ACCOUNT_ACTIVE], $by);
    }

    /** A self-registered account waiting for approval becomes active. */
    public function approve(User $user, ?User $by = null): void
    {
        $user->activate();
        AuditLog::record('user.approved', $user, "Approved registration {$user->email}", ['account_status' => User::ACCOUNT_PENDING], ['account_status' => User::ACCOUNT_ACTIVE], $by);
    }
}
