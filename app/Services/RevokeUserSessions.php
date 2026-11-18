<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class RevokeUserSessions
{
    public function revoke(User $user, ?string $exceptSession = null): void
    {
        if (config('session.driver') !== 'database') {
            return; // AuthenticateSession rejects changed password hashes on other drivers.
        }
        $query = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))->where('user_id', $user->id);
        if ($exceptSession !== null) $query->where('id', '!=', $exceptSession);
        $query->delete();
    }
}
