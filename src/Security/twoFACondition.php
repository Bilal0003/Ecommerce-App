<?php

namespace App\Security;

use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Condition\TwoFactorConditionInterface;

class twoFACondition implements TwoFactorConditionInterface
{

    /**
     * @inheritDoc
     */
    public function shouldPerformTwoFactorAuthentication(AuthenticationContextInterface $context): bool
    {
        // Condition: ask for 2FA when user submits reset-password form
        if ($context->getRequest()->isMethod('post')
            && $context->getRequest()->attributes->get('_route') === 'app_account_reset_pwd') {
            return true;
        } else {
            return false;
        }
    }
}