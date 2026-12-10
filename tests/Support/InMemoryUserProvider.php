<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;

class InMemoryUserProvider implements UserProvider
{
    /** @param list<User> $users */
    public function __construct(private array $users) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        foreach ($this->users as $user) {
            if ((string) $user->getAuthIdentifier() === (string) $identifier) {
                return $user;
            }
        }

        return null;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = $this->retrieveById($identifier);

        return $user && $user->getRememberToken() && hash_equals($user->getRememberToken(), $token)
            ? $user
            : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        $user->setRememberToken($token);
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        foreach ($this->users as $user) {
            if (isset($credentials['email']) && strcasecmp($user->email, $credentials['email']) === 0) {
                return $user;
            }
        }

        return null;
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        return isset($credentials['password']) && Hash::check($credentials['password'], $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if ($user instanceof User && ($force || Hash::needsRehash($user->getAuthPassword())) && isset($credentials['password'])) {
            $user->forceFill(['password' => Hash::make($credentials['password'])]);
        }
    }
}
