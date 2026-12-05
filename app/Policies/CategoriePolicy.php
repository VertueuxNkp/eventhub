<?php

namespace App\Policies;

use App\Models\User;

class CategoriePolicy
{
    public function store(User $user){
        return $user->isAdmin();
    }
}
