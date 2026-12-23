<?php

namespace App\Policies;

use App\Models\Column;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ColumnPolicy
{
    public function update(User $user, Column $column)
    {
        return $column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Column $column)
    {
        return $column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function createCard(User $user, Column $column)
    {
        return $column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
