<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserGuide;
use Illuminate\Auth\Access\Response;

class UserGuidePolicy
{
    /**
     * Panduan publik terbuka tanpa login; panduan peran hanya untuk peran itu
     * dan admin sebagai pengelola panduan.
     */
    public function view(?User $user, UserGuide $guide): Response
    {
        return $guide->isPublic() || $user?->id_role === $guide->id_role || $user?->hasRole('admin')
            ? Response::allow()
            : Response::deny('Panduan ini hanya untuk peran lain.');
    }
}
