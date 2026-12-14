<?php
namespace App\Support;
use App\Enums\LabeledEnum;

/**
 * Display values of a sign-up for the admin (German, Swiss formats)
 */

class ApplicationFormat
{
  /**
   * Swiss numbers grouped (+41 79 123 45 67), others as stored (E.164)
   */
  public static function phone(?string $phone): ?string
  {
    if (!$phone)
    {
      return null;
    }
    if (preg_match('/^\+41(\d{2})(\d{3})(\d{2})(\d{2})$/', $phone, $m))
    {
      return "+41 {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
    }
    return $phone;
  }

  /**
   * CHF without cents when whole: 2'400 / 2'400.50
   */
  public static function money($amount): ?string
  {
    if ($amount === null)
    {
      return null;
    }
    $amount = (float) $amount;
    $decimals = floor($amount) == $amount ? 0 : 2;
    return number_format($amount, $decimals, '.', "'");
  }

  public static function date($date): ?string
  {
    return $date ? $date->format('d.m.Y') : null;
  }

  public static function yesNo(?bool $value): ?string
  {
    return $value === null ? null : ($value ? 'Ja' : 'Nein');
  }

  /**
   * Label of an enum value; the stored value when it is no longer a case
   *
   * @param class-string<LabeledEnum> $enum
   */
  public static function label(string $enum, ?string $value): ?string
  {
    if ($value === null || $value === '')
    {
      return null;
    }
    return $enum::tryFrom($value)?->label() ?? $value;
  }
}
