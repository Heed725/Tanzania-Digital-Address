<?php

namespace App\Services;

use InvalidArgumentException;

class PhoneNumberService
{
    public function normalizeTanzaniaPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') return null;
        $digits = preg_replace('/[^0-9]/', '', trim($phone));
        if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
        if (str_starts_with($digits, '0')) $digits = '255'.substr($digits, 1);
        if (!str_starts_with($digits, '255')) throw new InvalidArgumentException('Namba ya simu si ya Tanzania.');
        $normalized = '+'.$digits;
        if (!$this->isValidTanzaniaPhone($normalized)) throw new InvalidArgumentException('Weka namba sahihi ya simu ya Tanzania.');
        return $normalized;
    }

    public function isValidTanzaniaPhone(?string $phone): bool
    {
        return is_string($phone) && (bool) preg_match('/^\+255[67][0-9]{8}$/', $phone);
    }
}
