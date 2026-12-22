<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $this->isOwner($user, $product) && ! $this->isArchived($product);
    }

    public function updateStatus(User $user, Product $product): bool
    {
        return $this->isOwner($user, $product) && ! $this->isArchived($product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin() || $this->isOwner($user, $product);
    }

    public function boost(User $user, Product $product): bool
    {
        return config('seklov.boost.enabled') && $this->isOwner($user, $product) && $product->status === 'tersedia';
    }

    /** Barang yang diarsipkan atau milik akun nonaktif hanya bisa dilihat pemilik dan admin. */
    public function view(?User $user, Product $product): bool
    {
        return (! $this->isArchived($product) && $product->seller?->is_active) || ($user && ($user->isAdmin() || $this->isOwner($user, $product)));
    }

    private function isArchived(Product $product): bool
    {
        return $product->status === 'diarsipkan';
    }

    private function isOwner(User $user, Product $product): bool
    {
        return (int) $product->seller_id === (int) $user->user_id;
    }
}
