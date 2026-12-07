<?php

namespace App\Services;

use App\Models\Customer;

class CustomerAccountProvisioner
{
    public function provision(string $name, string $email, ?string $phone): Customer
    {
        $email = mb_strtolower(trim($email));

        return Customer::findByEmail($email) ?? Customer::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'phone' => $phone],
        );
    }
}
