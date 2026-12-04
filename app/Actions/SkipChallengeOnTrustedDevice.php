<?php

namespace App\Actions;

use App\Support\TrustedDevice;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * Seperti bawaan Fortify, tetapi perangkat tepercaya melewati tantangan MFA.
 */
class SkipChallengeOnTrustedDevice extends RedirectIfTwoFactorAuthenticatable
{
    /** @var callable */
    private $next;

    public function handle($request, $next)
    {
        $this->next = $next;

        return parent::handle($request, $next);
    }

    protected function twoFactorChallengeResponse($request, $user)
    {
        if (TrustedDevice::isTrusted($request, $user)) {
            return ($this->next)($request);
        }

        return parent::twoFactorChallengeResponse($request, $user);
    }
}
