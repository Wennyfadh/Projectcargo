<?php

namespace App\Policies;

use App\Models\CustomerOrder;
use App\Models\User;

class CustomerOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOperator() || $user->isCustomer();
    }

    public function view(User $user, CustomerOrder $order): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $user->isCustomer() && $order->customer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isCustomer();
    }

    public function screen(User $user, CustomerOrder $order): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }
}
