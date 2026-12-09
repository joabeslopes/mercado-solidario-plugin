<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Database\DatabaseManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Person {

    public const TABLE_NAME = 'person';

    public int $id;
    public string $name;
    public ?string $cpf = null;
    public ?string $phone = null;
    public string $birth_date = '';

    public function __construct() {
        register_activation_hook(
            MERCADO_SOLIDARIO_DIR . 'mercado-solidario.php',
            [$this, 'create_table']
        );
    }

    public static function get_table_name(): string {
        return DatabaseManager::get_table_name(self::TABLE_NAME);
    }

    public static function create_table(): void {
        $columns = [
            'id bigint(20) unsigned NOT NULL auto_increment',
            'name varchar(255) NOT NULL',
            'cpf varchar(20) DEFAULT NULL',
            'phone varchar(20) DEFAULT NULL',
            'birth_date varchar(20) NOT NULL DEFAULT \'\'',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY (id)',
            'KEY cpf (cpf)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field((string) $id);
    }

    public function set_name($name): void {
        $this->name = sanitize_text_field($name ?? '');
    }

    public function set_cpf($cpf): void {
        if (empty($cpf)) {
            $this->cpf = null;
            return;
        }
        $sanit_cpf = strtoupper(sanitize_text_field($cpf));
        $this->cpf = preg_replace('/[^A-Z0-9]/', '', $sanit_cpf);
    }

    public function set_phone($phone): void {
        if (empty($phone)) {
            $this->phone = null;
            return;
        }
        $this->phone = preg_replace('/[^0-9]/', '', sanitize_text_field($phone));
    }

    public function set_birth_date($birth_date): void {
        $this->birth_date = sanitize_text_field($birth_date ?? '');
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;
            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            }
        }
    }

    public static function build_from_db(object|array $row): Person {
        $person = new Person();
        $person->fill_from_array((array) $row);
        return $person;
    }

    public static function get_by_id(int $id): ?Person {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE id = %d",
            [$id]
        );

        return $row ? self::build_from_db($row) : null;
    }

    public static function find_by_cpf(?string $cpf): ?Person {
        if (empty($cpf)) {
            return null;
        }

        $sanit_cpf = preg_replace('/[^A-Z0-9]/', '', strtoupper(sanitize_text_field($cpf)));
        if (empty($sanit_cpf)) {
            return null;
        }

        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE cpf = %s LIMIT 1",
            [$sanit_cpf]
        );

        return $row ? self::build_from_db($row) : null;
    }

    public function save(): bool {
        if (!isset($this->name) || $this->name === '') {
            return false;
        }

        $data = [
            'name'       => $this->name,
            'cpf'        => $this->cpf,
            'phone'      => $this->phone,
            'birth_date' => $this->birth_date ?? '',
        ];

        $format = ['%s', '%s', '%s', '%s'];

        if (isset($this->id) && $this->id > 0) {
            return DatabaseManager::update(
                self::TABLE_NAME,
                $data,
                ['id' => $this->id],
                $format,
                ['%d']
            );
        } else {
            $insert_id = DatabaseManager::insert(
                self::TABLE_NAME,
                $data,
                $format
            );

            if ($insert_id !== false) {
                $this->set_id($insert_id);
                return true;
            }
        }

        return false;
    }

    /**
     * Delete a person and all relations that this person_id has (family and entity relations)
     */
    public static function delete(int $id): bool {
        // Delete all relations that this person has
        DatabaseManager::delete(FamilyPerson::TABLE_NAME, ['person_id' => $id], ['%d']);
        DatabaseManager::delete(EntityPerson::TABLE_NAME, ['person_id' => $id], ['%d']);

        // Delete the person record
        return DatabaseManager::delete(self::TABLE_NAME, ['id' => $id], ['%d']) !== false;
    }
}
