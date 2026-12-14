<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Application;

use App\Modules\Identity\Contracts\Users;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class SubmitVendorApplication
{
    public function __construct(private Users $users) {}

    /** Submits an application for the authenticated applicant and returns its public identifier. */
    public function handle(int $applicantId, string $storeName, string $description, string $contactPhone, string $categoryFocus): string
    {
        $details = [
            'store_name' => $this->requiredText($storeName, 120),
            'description' => $this->requiredText($description, 4000),
            'contact_phone' => $this->requiredText($contactPhone, 32),
            'category_focus' => $this->requiredText($categoryFocus, 120),
        ];

        return DB::transaction(function () use ($applicantId, $details): string {
            if ($this->users->lockForUpdate($applicantId)->platformRole !== null) {
                throw new UserIsPlatformStaff("User {$applicantId} is platform staff.");
            }

            $now = now();
            $applications = DB::table('vendor_applications')->where('user_id', $applicantId);
            if ((clone $applications)->where('open_marker', 1)->lockForUpdate()->first(['id']) !== null) {
                throw new VendorApplicationUnavailable('This applicant already has an open application.');
            }
            if ($applications->where('status', 'rejected')->where('decided_at', '>', $now->copy()->subDays(30))
                ->lockForUpdate()->first(['id']) !== null) {
                throw new VendorApplicationUnavailable('This applicant must wait 30 days after rejection.');
            }

            $publicId = (string) Str::ulid();
            DB::table('vendor_applications')->insert([
                ...$details,
                'public_id' => $publicId,
                'user_id' => $applicantId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $publicId;
        }, 3);
    }

    private function requiredText(string $value, int $maxLength): string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException('An application field is empty or too long.');
        }

        return $value;
    }
}
