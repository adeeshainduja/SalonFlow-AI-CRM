<?php

use App\Services\SriLankanLocalizationService;

if (!function_exists('format_currency')) {
    /**
     * Format a monetary amount using Sri Lankan standard (Rs. 6,000.00)
     */
    function format_currency(float|int|string|null $amount, bool $showSymbol = true, string $symbol = SriLankanLocalizationService::CURRENCY_SYMBOL): string
    {
        return SriLankanLocalizationService::formatCurrency($amount, $showSymbol, $symbol);
    }
}

if (!function_exists('format_date')) {
    /**
     * Format date to Sri Lankan display standard (DD/MM/YYYY)
     */
    function format_date(mixed $date, string $format = SriLankanLocalizationService::DATE_FORMAT): string
    {
        return SriLankanLocalizationService::formatDate($date, $format);
    }
}

if (!function_exists('format_time')) {
    /**
     * Format time to Sri Lankan 12-hour AM/PM format
     */
    function format_time(mixed $time, string $format = SriLankanLocalizationService::TIME_FORMAT): string
    {
        return SriLankanLocalizationService::formatTime($time, $format);
    }
}

if (!function_exists('format_datetime')) {
    /**
     * Format datetime to Sri Lankan display standard (DD/MM/YYYY hh:mm AM/PM)
     */
    function format_datetime(mixed $datetime, string $format = SriLankanLocalizationService::DATETIME_FORMAT): string
    {
        return SriLankanLocalizationService::formatDateTime($datetime, $format);
    }
}

if (!function_exists('format_phone')) {
    /**
     * Format telephone number for presentation
     */
    function format_phone(?string $phone, bool $international = true): string
    {
        return SriLankanLocalizationService::formatPhone($phone, $international);
    }
}

if (!function_exists('normalize_phone')) {
    /**
     * Normalize telephone number to Sri Lankan format (+94...)
     */
    function normalize_phone(?string $phone): ?string
    {
        return SriLankanLocalizationService::normalizePhoneNumber($phone);
    }
}

if (!function_exists('lkr_symbol')) {
    /**
     * Get Sri Lankan currency symbol
     */
    function lkr_symbol(): string
    {
        return SriLankanLocalizationService::CURRENCY_SYMBOL;
    }
}

if (!function_exists('sl_timezone')) {
    /**
     * Get Sri Lankan default timezone
     */
    function sl_timezone(): string
    {
        return SriLankanLocalizationService::DEFAULT_TIMEZONE;
    }
}
