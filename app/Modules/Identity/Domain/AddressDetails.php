<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

use InvalidArgumentException;

final readonly class AddressDetails
{
    public function __construct(
        public string $recipientName,
        public string $phone,
        public string $line1,
        public ?string $line2,
        public string $city,
        public string $postcode,
        public MalaysianState $state,
    ) {
        foreach ([
            'recipient name' => [$recipientName, 255],
            'phone' => [$phone, 32],
            'address line 1' => [$line1, 255],
            'city' => [$city, 255],
        ] as $field => [$value, $max]) {
            if (trim($value) === '' || mb_strlen($value) > $max) {
                throw new InvalidArgumentException("Invalid $field.");
            }
        }

        if ($line2 !== null && mb_strlen($line2) > 255) {
            throw new InvalidArgumentException('Invalid address line 2.');
        }

        if (! preg_match('/\A[0-9]{5}\z/', $postcode)) {
            throw new InvalidArgumentException('A Malaysian postcode must contain exactly five digits.');
        }
    }
}
