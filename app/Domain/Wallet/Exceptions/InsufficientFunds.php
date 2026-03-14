<?php

namespace App\Domain\Wallet\Exceptions;

use DomainException;

class InsufficientFunds extends DomainException
{
    protected $message = 'Insufficient available balance.';
}
