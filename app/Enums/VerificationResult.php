<?php

namespace App\Enums;

/**
 * Outcome of opening a guest booking's email-verification link.
 */
enum VerificationResult: string
{
    case Verified = 'verified';
    case AlreadyVerified = 'already_verified';
    case Expired = 'expired';
    case Invalid = 'invalid';
}
