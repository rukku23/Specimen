<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CardPolicy
{
    public function update(User $user, Card $card)
    {
        return $card->column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Card $card)
    {
        return $card->column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function move(User $user, Card $card)
    {
        return $card->column->board->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
