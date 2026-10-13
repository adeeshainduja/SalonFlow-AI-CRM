<?php

namespace App\Services;

use Carbon\Carbon;

class SriLankanLocalizationService
{
    public const COUNTRY_NAME = 'Sri Lanka';
    public const COUNTRY_CODE = 'LK';
    public const CURRENCY_CODE = 'LKR';
    public const CURRENCY_SYMBOL = 'Rs.';
    public const DEFAULT_TIMEZONE = 'Asia/Colombo';
    public const DIALING_CODE = '+94';
    public const DATE_FORMAT = 'd/m/Y'; // DD/MM/YYYY
    public const TIME_FORMAT = 'h:i A'; // 12-hour AM/PM
    public const DATETIME_FORMAT = 'd/m/Y h:i A';

    /**
     * Sri Lanka 9 Provinces and their 25 constituent Districts
     */
    public const PROVINCES_AND_DISTRICTS = [
        'Western' => [
            'Colombo',
            'Gampaha',
            'Kalutara',
        ],
        'Central' => [
            'Kandy',
            'Matale',
            'Nuwara Eliya',
        ],
        'Southern' => [
            'Galle',
            'Matara',
            'Hambantota',
        ],
        'Northern' => [
            'Jaffna',
            'Kilinochchi',
            'Mannar',
            'Vavuniya',
            'Mullaitivu',
        ],
        'Eastern' => [
            'Batticaloa',
            'Ampara',
            'Trincomalee',
        ],
        'North Western' => [
            'Kurunegala',
            'Puttalam',
        ],
        'North Central' => [
            'Anuradhapura',
            'Polonnaruwa',
        ],
        'Uva' => [
            'Badulla',
            'Monaragala',
        ],
        'Sabaragamuwa' => [
            'Ratnapura',
            'Kegalle',
        ],
    ];

    /**
     * Get all Sri Lankan provinces
     */
    public static function getProvinces(): array
    {
        return array_keys(self::PROVINCES_AND_DISTRICTS);
    }

    /**
     * Get all 25 Sri Lankan districts
     */
    public static function getAllDistricts(): array
    {
        $districts = [];
        foreach (self::PROVINCES_AND_DISTRICTS as $list) {
            $districts = array_merge($districts, $list);
        }
        sort($districts);
        return $districts;
    }

    /**
     * Get districts for a given province
     */
    public static function getDistrictsForProvince(?string $province): array
    {
        if (!$province) {
            return self::getAllDistricts();
        }

        foreach (self::PROVINCES_AND_DISTRICTS as $prov => $districts) {
            if (strcasecmp($prov, trim($province)) === 0) {
                return $districts;
            }
        }

        return self::getAllDistricts();
    }

    /**
     * Find province for a given district
     */
    public static function getProvinceForDistrict(?string $district): ?string
    {
        if (!$district) {
            return null;
        }

        $clean = trim($district);
        foreach (self::PROVINCES_AND_DISTRICTS as $province => $districts) {
            foreach ($districts as $d) {
                if (strcasecmp($d, $clean) === 0) {
                    return $province;
                }
            }
        }

        return null;
    }

    /**
     * Normalize Sri Lankan phone numbers to international E.164 standard (+94XXXXXXXXX)
     *
     * Handles:
     * - 0771234567   -> +94771234567
     * - 0112345678   -> +94112345678 (landline)
     * - +94771234567 -> +94771234567
     * - 94771234567  -> +94771234567
     * - 771234567    -> +94771234567
     * - +94 (77) 123-4567 -> +94771234567
     */
    public static function normalizePhoneNumber(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        // Keep leading plus indicator if present
        $hasPlus = str_starts_with($trimmed, '+');

        // Extract digits only
        $digits = preg_replace('/[^0-9]/', '', $trimmed);
        if ($digits === '') {
            return null;
        }

        // If starts with 0 and has 10 digits (e.g. 0771234567 or 0112345678)
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+94' . substr($digits, 1);
        }

        // If starts with 94 and has 11 digits (e.g. 94771234567)
        if (str_starts_with($digits, '94') && strlen($digits) === 11) {
            return '+' . $digits;
        }

        // If 9 digits without leading 0 (e.g. 771234567 or 112345678)
        if (strlen($digits) === 9 && in_array(substr($digits, 0, 1), ['7', '1', '2', '3', '4', '5', '6', '8', '9'])) {
            return '+94' . $digits;
        }

        // If already formatted with +94
        if ($hasPlus && str_starts_with($digits, '94')) {
            return '+' . $digits;
        }

        // Fallback: if starts with 0
        if (str_starts_with($digits, '0')) {
            return '+94' . substr($digits, 1);
        }

        return $hasPlus ? '+' . $digits : $digits;
    }

    /**
     * Check if a phone number matches valid Sri Lankan mobile or landline patterns
     */
    public static function isValidPhoneNumber(?string $phone): bool
    {
        if (!$phone) {
            return false;
        }

        $normalized = self::normalizePhoneNumber($phone);
        if (!$normalized) {
            return false;
        }

        // Valid Sri Lankan format: +94 followed by 9 digits
        // Mobile prefixes: 70, 71, 72, 74, 75, 76, 77, 78
        // Major landlines: 11, 21, 23, 24, 25, 26, 27, 31, 32, 33, 34, 35, 36, 37, 38, 41, 45, 47, 51, 52, 54, 55, 57, 63, 65, 66, 67, 81, 91
        return (bool) preg_match('/^\+94[0-9]{9}$/', $normalized);
    }

    /**
     * Format normalized phone number for friendly presentation
     * e.g. +94771234567 -> +94 77 123 4567 or local 077 123 4567
     */
    public static function formatPhone(?string $phone, bool $international = true): string
    {
        if (!$phone) {
            return '';
        }

        $normalized = self::normalizePhoneNumber($phone);
        if (!$normalized || !preg_match('/^\+94(\d{2})(\d{3})(\d{4})$/', $normalized, $matches)) {
            return $phone;
        }

        if ($international) {
            return "+94 {$matches[1]} {$matches[2]} {$matches[3]}";
        }

        return "0{$matches[1]} {$matches[2]} {$matches[3]}";
    }

    /**
     * Generate common search variants for a phone number
     */
    public static function phoneSearchVariants(?string $query): array
    {
        if (!$query) {
            return [];
        }

        $digits = preg_replace('/[^0-9]/', '', $query);
        if (!$digits) {
            return [trim($query)];
        }

        $variants = [$digits];
        $normalized = self::normalizePhoneNumber($query);

        if ($normalized) {
            $variants[] = $normalized;
            $variants[] = ltrim($normalized, '+');
            if (str_starts_with($normalized, '+94')) {
                $local = '0' . substr($normalized, 3);
                $variants[] = $local;
                $variants[] = substr($normalized, 3); // 9-digit
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * Validate Sri Lankan National Identity Card (NIC)
     * - Old NIC: 9 digits followed by V or X (e.g. 951234567V)
     * - New NIC: 12 digits (e.g. 199512345678)
     */
    public static function isValidNic(?string $nic): bool
    {
        if (!$nic) {
            return false;
        }

        $clean = strtoupper(trim($nic));

        // Old NIC format: 9 digits + V/X
        if (preg_match('/^[0-9]{9}[VX]$/', $clean)) {
            return true;
        }

        // New NIC format: 12 digits
        if (preg_match('/^[0-9]{12}$/', $clean)) {
            return true;
        }

        return false;
    }

    /**
     * Format currency amount according to Sri Lankan standard
     * Convention: Rs. 6,000.00
     */
    public static function formatCurrency(float|int|string|null $amount, bool $showSymbol = true, string $symbol = self::CURRENCY_SYMBOL): string
    {
        $num = (float) ($amount ?? 0);
        $formatted = number_format(abs($num), 2, '.', ',');

        $prefix = $showSymbol ? $symbol . ' ' : '';

        if ($num < 0) {
            return '-' . $prefix . $formatted;
        }

        return $prefix . $formatted;
    }

    /**
     * Parse and format date in Sri Lankan display format (DD/MM/YYYY)
     */
    public static function formatDate(mixed $date, string $format = self::DATE_FORMAT): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            if ($date instanceof Carbon) {
                return $date->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            if ($date instanceof \DateTimeInterface) {
                return Carbon::instance($date)->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            return Carbon::parse($date, self::DEFAULT_TIMEZONE)->format($format);
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }

    /**
     * Parse and format time in Sri Lankan display format (12-hour AM/PM)
     */
    public static function formatTime(mixed $date, string $format = self::TIME_FORMAT): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            if ($date instanceof Carbon) {
                return $date->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            if ($date instanceof \DateTimeInterface) {
                return Carbon::instance($date)->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            return Carbon::parse($date, self::DEFAULT_TIMEZONE)->format($format);
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }

    /**
     * Parse and format datetime in Sri Lankan display format (DD/MM/YYYY hh:mm AM/PM)
     */
    public static function formatDateTime(mixed $date, string $format = self::DATETIME_FORMAT): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            if ($date instanceof Carbon) {
                return $date->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            if ($date instanceof \DateTimeInterface) {
                return Carbon::instance($date)->setTimezone(self::DEFAULT_TIMEZONE)->format($format);
            }

            return Carbon::parse($date, self::DEFAULT_TIMEZONE)->format($format);
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }

    /**
     * Supported Sri Lankan languages with readiness state
     */
    public static function supportedLanguages(): array
    {
        return [
            'en' => [
                'code' => 'en',
                'name' => 'English',
                'native' => 'English',
                'status' => 'operational',
                'label' => 'English (Operational)',
            ],
            'si' => [
                'code' => 'si',
                'name' => 'Sinhala',
                'native' => 'සිංහල',
                'status' => 'preview',
                'label' => 'Sinhala / සිංහල (Preview)',
            ],
            'ta' => [
                'code' => 'ta',
                'name' => 'Tamil',
                'native' => 'தமிழ்',
                'status' => 'preview',
                'label' => 'Tamil / தமிழ் (Preview)',
            ],
        ];
    }
}
