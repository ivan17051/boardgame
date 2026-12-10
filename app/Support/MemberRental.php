<?php

namespace App\Support;

use App\Models\Member;
use App\Services\PhoneNumberService;
use Illuminate\Validation\Rule;

class MemberRental
{
    public static function phone(string $number): string
    {
        $number = preg_replace('/[\s().-]+/', '', $number);
        if (strpos($number, '+') === 0) {
            return $number;
        }
        if (strpos($number, '62') === 0) {
            return '+'.$number;
        }

        return app(PhoneNumberService::class)->normalize(null, $number);
    }

    public static function rules(): array
    {
        return ['nullable', 'integer', Rule::exists('m_members', 'id')];
    }

    public static function customer(array $input): array
    {
        if (empty($input['member_id'])) {
            unset($input['member_id']);

            return $input;
        }

        $member = Member::query()->findOrFail($input['member_id']);
        $input['nama_customer'] = $member->nama;
        $input['tipe_customer'] = RentalCheckout::CUSTOMER_MEMBER;
        $input['no_hp'] = $member->no_hp;

        return $input;
    }
}
