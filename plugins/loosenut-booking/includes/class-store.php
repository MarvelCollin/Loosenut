<?php

defined('ABSPATH') || exit;

final class LN_Booking_Store
{
    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'ln_bookings';
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned NOT NULL,
            item_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            slot_start datetime NOT NULL,
            bike varchar(190) NOT NULL DEFAULT '',
            payment varchar(20) NOT NULL DEFAULT 'full',
            status varchar(20) NOT NULL DEFAULT 'confirmed',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY item_id (item_id),
            KEY slot_status (slot_start, status),
            KEY order_id (order_id)
        ) {$charset};");
        update_option('ln_booking_db_version', LN_BOOKING_DB_VERSION);
    }

    public static function taken(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT slot_start, COUNT(*) AS n FROM ' . self::table() . " WHERE status = 'confirmed' AND slot_start BETWEEN %s AND %s GROUP BY slot_start",
            $from->format('Y-m-d H:i:s'),
            $to->format('Y-m-d H:i:s')
        ));
        $taken = [];
        foreach ($rows as $row) {
            $taken[substr(str_replace(' ', 'T', $row->slot_start), 0, 16)] = (int) $row->n;
        }
        return $taken;
    }

    public static function free_stands(DateTimeImmutable $slot): int
    {
        $taken = self::taken($slot, $slot);
        return LN_Booking_Schedule::stands() - ($taken[LN_Booking_Schedule::key($slot)] ?? 0);
    }

    public static function record(int $order_id, int $item_id, int $product_id, DateTimeImmutable $slot, string $bike, string $payment): void
    {
        global $wpdb;
        $wpdb->replace(self::table(), [
            'order_id'   => $order_id,
            'item_id'    => $item_id,
            'product_id' => $product_id,
            'slot_start' => $slot->format('Y-m-d H:i:s'),
            'bike'       => mb_substr($bike, 0, 190),
            'payment'    => $payment,
            'status'     => 'confirmed',
            'created_at' => current_time('mysql'),
        ]);
    }

    public static function set_status_for_order(int $order_id, string $status): void
    {
        global $wpdb;
        $wpdb->query($wpdb->prepare('UPDATE ' . self::table() . " SET status = %s WHERE order_id = %d AND status <> 'withdrawn'", $status, $order_id));
    }

    public static function withdraw(int $id): bool
    {
        global $wpdb;
        return (bool) $wpdb->update(self::table(), ['status' => 'withdrawn'], ['id' => $id, 'status' => 'confirmed']);
    }

    public static function lock(): bool
    {
        global $wpdb;
        return (bool) $wpdb->get_var("SELECT GET_LOCK('ln_booking_slots', 5)");
    }

    public static function unlock(): void
    {
        global $wpdb;
        $wpdb->query("SELECT RELEASE_LOCK('ln_booking_slots')");
    }

    public static function for_order(int $order_id): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM ' . self::table() . ' WHERE order_id = %d ORDER BY slot_start ASC, id ASC',
            $order_id
        ));
    }

    public static function find(int $id): ?object
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id = %d', $id)) ?: null;
    }

    public static function move_if_free(int $id, DateTimeImmutable $slot): bool
    {
        global $wpdb;
        if (!self::lock()) {
            return false;
        }
        $moved = false;
        if (self::free_stands($slot) >= 1) {
            $moved = (bool) $wpdb->update(self::table(), ['slot_start' => $slot->format('Y-m-d H:i:s')], ['id' => $id, 'status' => 'confirmed']);
        }
        self::unlock();
        return $moved;
    }

    public static function upcoming(int $limit = 200): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM ' . self::table() . ' WHERE slot_start >= %s ORDER BY slot_start ASC, id ASC LIMIT %d',
            LN_Booking_Schedule::now()->setTime(0, 0)->format('Y-m-d H:i:s'),
            $limit
        ));
    }
}
