<?php

namespace App\Domain\Wallet\Exceptions;

use DomainException;

class CurrencyMismatch extends DomainException
{
    protected $message = 'Wallet assets must match for transfer.';
}
