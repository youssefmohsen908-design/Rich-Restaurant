<?php

namespace App\Support;

/**
 * Shows prices in the customer's country currency.
 * Stored prices are always AED. The country comes from the signed-in account, else the session, else the default.
 */
class Money
{
    public static function countries(): array
    {
        return (array) config('rich.countries', []);
    }

    public static function codes(): array
    {
        return array_keys(static::countries());
    }

    /** The country code in use for this visitor. */
    public static function current(): string
    {
        $user = auth()->user();
        $candidates = [$user?->country, session('country'), config('rich.default_country', 'AE')];
        foreach ($candidates as $code) {
            if (is_string($code) && isset(static::countries()[$code])) {
                return $code;
            }
        }

        return 'AE';
    }

    public static function info(?string $code = null): array
    {
        $countries = static::countries();

        return $countries[$code ?? static::current()] ?? $countries['AE'];
    }

    /** Converts an AED amount into the given (or current) country's currency, rounded to its decimals. */
    public static function convert(float $aed, ?string $code = null): float
    {
        $info = static::info($code);

        return round($aed * (float) $info['rate'], (int) $info['decimals']);
    }

    /** Number only, e.g. "1,234.50". */
    public static function amount(float $aed, ?string $code = null): string
    {
        $info = static::info($code);

        return number_format(static::convert($aed, $code), (int) $info['decimals']);
    }

    /** Number plus currency label, e.g. "68.00 AED" or "68.00 د.إ" in Arabic. */
    public static function format(float $aed, ?string $code = null): string
    {
        $info = static::info($code);
        $label = app()->getLocale() === 'ar' ? $info['label_ar'] : $info['currency'];

        return static::amount($aed, $code) . ' ' . $label;
    }

    public static function adminRate(): float
    {
        return (float) config('rich.admin_currency.aed_per_usd', 3.6725);
    }

    /** Admin display: an AED amount shown in USD, e.g. "$12.50". */
    public static function adminFormat(float $aed): string
    {
        return '$' . number_format(round($aed / static::adminRate(), 2), 2);
    }

    /** Admin form value: an AED amount written as USD with 2 decimals, e.g. "3.40". */
    public static function adminInput(?float $aed): string
    {
        return $aed === null ? '' : number_format(round($aed / static::adminRate(), 2), 2, '.', '');
    }

    /** Admin input (USD) converted back to AED for storage. */
    public static function adminToAed(float $usd): float
    {
        return round($usd * static::adminRate(), 2);
    }

    /** True when the visitor's currency differs from the AED settlement currency. */
    public static function isForeign(?string $code = null): bool
    {
        return static::info($code)['currency'] !== 'AED';
    }
}
