<?php

namespace App\Validator;

use App\Security\OtpCustomProvider;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class ValidOTPCodeValidator extends ConstraintValidator
{
    public function __construct(private readonly Security          $security,

                                private readonly OtpCustomProvider $customProvider)
    {
    }

    /**
     * @inheritDoc
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        // returning when its empty, to avoid showing 2 error messages
        // since NotBlank constraint already invalidates the form when no value is given
        $user = $this->security->getUser();

        if (!$value || !$user->isEmailAuthEnabled()) {
            return;
        }
        if (!$this->customProvider->validateAuthenticationCode($user, (string)$value)) {
            $this->context
                ->BuildViolation($constraint->message)
                ->addViolation();
        }
    }
}