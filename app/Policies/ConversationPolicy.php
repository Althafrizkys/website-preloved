<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return (int) $conversation->buyer_id === (int) $user->user_id
            || (int) $conversation->seller_id === (int) $user->user_id;
    }

    /** Chat dari halaman profil, tanpa barang tertentu. */
    public function startDirect(User $user, User $other): bool
    {
        return ! $user->isAdmin()
            && ! $other->isAdmin()
            && (int) $other->user_id !== (int) $user->user_id
            && (bool) $other->is_active;
    }

    public function start(User $user, Product $product): bool
    {
        return ! $user->isAdmin()
            && (int) $product->seller_id !== (int) $user->user_id
            && (bool) $product->seller?->is_active;
    }
}