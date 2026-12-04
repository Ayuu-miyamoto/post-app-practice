<?php

namespace App\Policies;

use App\Models\Reply;
use App\Models\User;

class ReplyPolicy
{
    /** リプライを消せるのは書いた本人だけ（ポストの投稿者でも他人のリプライは消せない） */
    public function delete(User $user, Reply $reply): bool
    {
        return $user->id === $reply->user_id;
    }
}
