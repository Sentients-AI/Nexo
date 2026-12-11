<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

use App\Modules\Vendors\Domain\MemberRole;

/**
 * The vendor a user acts for, resolved from their active membership
 * (ADR-0011 Decision 5). It is immutable and is never built from client
 * input.
 *
 * It is a data carrier, not a credential and not proof of authorisation
 * (amendment C): every vendor-scoped operation re-validates it against the
 * database inside its own transaction. Resolution does not consider the
 * vendor's status; whether that status allows an action is checked per
 * action.
 */
final readonly class VendorContext
{
    public function __construct(
        public int $vendorId,
        public int $memberId,
        public int $userId,
        public MemberRole $role,
    ) {}
}
