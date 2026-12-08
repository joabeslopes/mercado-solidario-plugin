<?php

namespace Mercado_Solidario\Database;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class DatabaseManager {

    public const FAMILIES_TABLE = 'ms__families';
    public const DEPENDANTS_TABLE = 'ms__family_dependants';

    public function __construct() {
        register_activation_hook(
            MERCADO_SOLIDARIO_DIR . 'mercado-solidario.php',
            [$this, 'create_tables']
        );
    }

    public static function get_families_table_name(): string {
        global $wpdb;
        return $wpdb->prefix . self::FAMILIES_TABLE;
    }

    public static function get_dependants_table_name(): string {
        global $wpdb;
        return $wpdb->prefix . self::DEPENDANTS_TABLE;
    }

    public function create_tables(): void {
        global $wpdb;

        $families_table = self::get_families_table_name();
        $dependants_table = self::get_dependants_table_name();

        $charset_collate = $wpdb->get_charset_collate();

        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        // Check if families table exists, create if not
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $families_table)) !== $families_table) {
            $sql = "CREATE TABLE {$families_table} (
                id bigint(20) unsigned NOT NULL auto_increment,
                year int(4) NOT NULL,
                period tinyint(2) NOT NULL,
                name varchar(255) NOT NULL,
                cpf varchar(20) NOT NULL,
                phone varchar(20) NOT NULL,
                birth_date varchar(20) NOT NULL DEFAULT '',
                notes text,
                addr_cep varchar(10) NOT NULL,
                addr_number int(11) NOT NULL,
                addr_compl varchar(100) NOT NULL DEFAULT '',
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY  (id),
                KEY cpf (cpf),
                KEY phone (phone),
                KEY year_period (year, period)
            ) {$charset_collate};";

            dbDelta($sql);
        }

        // Check if family dependants table exists, create if not
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $dependants_table)) !== $dependants_table) {
            $sql = "CREATE TABLE {$dependants_table} (
                id bigint(20) unsigned NOT NULL auto_increment,
                family_id bigint(20) unsigned NOT NULL,
                name varchar(255) NOT NULL,
                birth_date varchar(20) NOT NULL DEFAULT '',
                relation varchar(100) NOT NULL DEFAULT '',
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY  (id),
                KEY family_id (family_id)
            ) {$charset_collate};";

            dbDelta($sql);
        }
    }
}
