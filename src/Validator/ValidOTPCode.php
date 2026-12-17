<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class ValidOTPCode extends Constraint
{
    public string $message = "Invalid or expired Code.";
}