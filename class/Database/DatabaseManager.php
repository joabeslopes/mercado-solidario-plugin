<?php

namespace Mercado_Solidario\Database;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class DatabaseManager {

    public const PREFIX = 'ms_';

    /**
     * Get the full table name including WordPress prefix and plugin prefix (ms_)
     */
    public static function get_table_name(string $table): string {
        global $wpdb;

        if (str_starts_with($table, $wpdb->prefix . self::PREFIX)) {
            return $table;
        }

        if (str_starts_with($table, self::PREFIX)) {
            return $wpdb->prefix . $table;
        }

        return $wpdb->prefix . self::PREFIX . $table;
    }

    /**
     * Check if a table exists in the database
     */
    public static function table_exists(string $table): bool {
        global $wpdb;
        $table_name = self::get_table_name($table);

        return $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) === $table_name;
    }

    /**
     * Create table using dbDelta if it does not already exist
     *
     * @param string $table Table name or suffix
     * @param array $columns Column definitions
     * @param array $keys Indexes/keys definitions
     */
    public static function create_table(string $table, array $columns, array $keys = []): bool {
        global $wpdb;

        $table_name = self::get_table_name($table);

        if (self::table_exists($table_name)) {
            return false;
        }

        $charset_collate = $wpdb->get_charset_collate();

        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        $lines = array_merge($columns, $keys);
        $definition = implode(",\n            ", $lines);

        $sql = "CREATE TABLE {$table_name} (\n            {$definition}\n        ) {$charset_collate};";

        dbDelta($sql);

        return true;
    }

    /**
     * Insert a row into the table
     */
    public static function insert(string $table, array $data, array $format = []): int|false {
        global $wpdb;
        $table_name = self::get_table_name($table);

        $result = $wpdb->insert($table_name, $data, !empty($format) ? $format : null);

        if ($result !== false) {
            return (int) $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Update rows in the table
     */
    public static function update(string $table, array $data, array $where, array $format = [], array $where_format = []): bool {
        global $wpdb;
        $table_name = self::get_table_name($table);

        $result = $wpdb->update(
            $table_name,
            $data,
            $where,
            !empty($format) ? $format : null,
            !empty($where_format) ? $where_format : null
        );

        return $result !== false;
    }

    /**
     * Delete rows from the table
     */
    public static function delete(string $table, array $where, array $where_format = []): int|false {
        global $wpdb;
        $table_name = self::get_table_name($table);

        return $wpdb->delete($table_name, $where, !empty($where_format) ? $where_format : null);
    }

    /**
     * Get a single row
     */
    public static function get_row(string $query, array $params = []): ?array {
        global $wpdb;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        $row = $wpdb->get_row($query, \ARRAY_A);

        return !empty($row) ? $row : null;
    }

    /**
     * Get multiple rows
     */
    public static function get_results(string $query, array $params = []): array {
        global $wpdb;

        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }

        $results = $wpdb->get_results($query, \ARRAY_A);

        return !empty($results) ? $results : [];
    }

    /**
     * Escape string for LIKE query
     */
    public static function esc_like(string $text): string {
        global $wpdb;
        return $wpdb->esc_like($text);
    }

    /**
     * Prepare a query
     */
    public static function prepare(string $query, ...$args): string {
        global $wpdb;
        return $wpdb->prepare($query, ...$args);
    }
}
