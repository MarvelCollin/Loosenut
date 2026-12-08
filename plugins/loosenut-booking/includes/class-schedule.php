<?php

defined('ABSPATH') || exit;

final class LN_Booking_Schedule
{
    public const DEFAULT_STANDS = 2;
    public const LEAD_MINUTES = 120;
    public const DAYS_AHEAD = 12;
    public const SLOT_MINUTES = 30;

    public const DAY_NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public const DEFAULT_WEEK = [
        1 => null,
        2 => ['08:00', '18:00', '08:00', '11:00'],
        3 => ['08:00', '18:00', '08:00', '11:00'],
        4 => ['08:00', '18:00', '08:00', '11:00'],
        5 => ['08:00', '18:00', '08:00', '11:00'],
        6 => ['09:00', '16:00', '09:00', '12:00'],
        7 => null,
    ];

    public static function week(): array
    {
        $saved = get_option('ln_booking_week');
        $week = [];
        foreach (self::DEFAULT_WEEK as $day => $default) {
            $row = is_array($saved) && array_key_exists($day, $saved) ? $saved[$day] : $default;
            $week[$day] = self::valid_day($row) ? array_values($row) : null;
        }
        return $week;
    }

    public static function valid_day($row): bool
    {
        if (!is_array($row) || count($row) !== 4) {
            return false;
        }
        foreach ($row as $time) {
            if (!is_string($time) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                return false;
            }
        }
        [$open, $close, $from, $to] = array_values($row);
        return $open < $close && $from <= $to && $from >= $open && $to < $close;
    }

    public static function clock(string $time, bool $meridiem = true): string
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        if ($hour === 12 && $minute === 0) {
            return 'noon';
        }
        $text = (($hour % 12) ?: 12) . ':' . sprintf('%02d', $minute);
        return $meridiem ? $text . ($hour < 12 ? ' am' : ' pm') : $text;
    }

    public static function span(string $from, string $to): string
    {
        $same_half = $from !== '12:00' && $to !== '12:00' && ($from < '12:00') === ($to < '12:00');
        return self::clock($from, !$same_half) . ' to ' . self::clock($to);
    }

    private static function next_day(int $day): int
    {
        return $day % 7 + 1;
    }

    private static function ordered_week(): array
    {
        $week = self::week();
        $start = 1;
        foreach ($week as $day => $row) {
            if ($row && !$week[$day === 1 ? 7 : $day - 1]) {
                $start = $day;
                break;
            }
        }
        $ordered = [];
        for ($i = 0, $day = $start; $i < 7; $i++, $day = self::next_day($day)) {
            $ordered[$day] = $week[$day];
        }
        return $ordered;
    }

    private static function day_range(int $from, int $to): string
    {
        if ($from === $to) {
            return self::DAY_NAMES[$from];
        }
        return self::DAY_NAMES[$from] . (self::next_day($from) === $to ? ' and ' : ' to ') . self::DAY_NAMES[$to];
    }

    private static function grouped(callable $value): array
    {
        $groups = [];
        foreach (self::ordered_week() as $day => $row) {
            if (!$row) {
                continue;
            }
            $text = $value($row);
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last][2] === $text && self::next_day($groups[$last][1]) === $day) {
                $groups[$last][1] = $day;
                continue;
            }
            $groups[] = [$day, $day, $text];
        }
        return array_map(fn($group) => [self::day_range($group[0], $group[1]), $group[2]], $groups);
    }

    private static function join(array $parts): string
    {
        $last = array_pop($parts);
        return $parts ? implode(', ', $parts) . ' and ' . $last : (string) $last;
    }

    public static function hours_lines(): array
    {
        $lines = self::grouped(fn($row) => self::span($row[0], $row[1]));
        $closed = array_keys(array_filter(self::ordered_week(), fn($row) => !$row));
        if ($closed) {
            $lines[] = [self::join(array_map(fn($day) => self::DAY_NAMES[$day], $closed)), 'Closed'];
        }
        return $lines;
    }

    public static function shop_hours_text(): string
    {
        $lines = self::grouped(fn($row) => self::span($row[0], $row[1]));
        return $lines ? self::join(array_map(fn($line) => $line[0] . ' ' . $line[1], $lines)) : 'by appointment only';
    }

    public static function dropoff_text(): string
    {
        $lines = self::grouped(fn($row) => self::span($row[2], $row[3]));
        return $lines ? self::join(array_map(fn($line) => $line[0] . ' ' . $line[1], $lines)) : 'by appointment only';
    }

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
        $row = self::week()[(int) $day->format('N')];
        if (!$row || in_array($day->format('Y-m-d'), self::closed_dates(), true)) {
            return [];
        }
        [, , $from, $to] = $row;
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
        foreach (self::open_days()[$slot->format('Y-m-d')] ?? [] as $offered) {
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
