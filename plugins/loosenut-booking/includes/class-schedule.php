<?php

defined('ABSPATH') || exit;

final class LN_Booking_Schedule
{
    public const DEFAULT_STANDS = 2;
    public const LEAD_MINUTES = 120;
    public const DAYS_AHEAD = 12;
    public const SLOT_MINUTES = 30;

    private const OPENING = [
        2 => ['08:00', '11:00'],
        3 => ['08:00', '11:00'],
        4 => ['08:00', '11:00'],
        5 => ['08:00', '11:00'],
        6 => ['09:00', '12:00'],
    ];

    public static function timezone(): DateTimeZone
    {
        return wp_timezone();
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::timezone());
    }

    public static function stands(): int
    {
        return max(1, min(6, (int) get_option('ln_booking_stands', self::DEFAULT_STANDS)));
    }

    public static function closed_dates(): array
    {
        return (array) get_option('ln_booking_closed_dates', []);
    }

    public static function slots_for_day(DateTimeImmutable $day): array
    {
        $weekday = (int) $day->format('N');
        if (!isset(self::OPENING[$weekday]) || in_array($day->format('Y-m-d'), self::closed_dates(), true)) {
            return [];
        }
        [$from, $to] = self::OPENING[$weekday];
        $cursor = $day->setTime(...array_map('intval', explode(':', $from)));
        $last = $day->setTime(...array_map('intval', explode(':', $to)));
        $earliest = self::now()->modify('+' . self::LEAD_MINUTES . ' minutes');
        $slots = [];
        while ($cursor <= $last) {
            if ($cursor > $earliest) {
                $slots[] = $cursor;
            }
            $cursor = $cursor->modify('+' . self::SLOT_MINUTES . ' minutes');
        }
        return $slots;
    }

    public static function open_days(): array
    {
        $days = [];
        $day = self::now()->setTime(0, 0);
        $guard = 0;
        while (count($days) < self::DAYS_AHEAD && $guard < 40) {
            $slots = self::slots_for_day($day);
            if ($slots) {
                $days[$day->format('Y-m-d')] = $slots;
            }
            $day = $day->modify('+1 day');
            $guard++;
        }
        return $days;
    }

    public static function parse(string $value): ?DateTimeImmutable
    {
        $slot = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value, self::timezone());
        if (!$slot || $slot->format('Y-m-d\TH:i') !== $value) {
            return null;
        }
        return $slot;
    }

    public static function is_offered(DateTimeImmutable $slot): bool
    {
        foreach (self::slots_for_day($slot->setTime(0, 0)) as $offered) {
            if ($offered == $slot) {
                return true;
            }
        }
        return false;
    }

    public static function key(DateTimeImmutable $slot): string
    {
        return $slot->format('Y-m-d\TH:i');
    }

    public static function label(DateTimeImmutable $slot): string
    {
        return wp_date('l j F, g:i a', $slot->getTimestamp(), self::timezone());
    }
}
