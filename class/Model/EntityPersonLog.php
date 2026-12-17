<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Response;
use WP_REST_Request;
use DateTime;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityPersonLog extends Base\Model {

    public const TABLE_NAME = 'entity_person_log';

    public int $id = 0;
    public int $entity_id = 0;
    public int $person_id = 0;
    public string $date = '';
    public string $time = '';
    public string $registry = '';

    // Stored keys: lowercase and without accents. Labels are built in the frontend
    private array $allowed_registry = ['presente', 'ausente'];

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
            'id bigint(20) unsigned NOT NULL AUTO_INCREMENT',
            'entity_id bigint(20) unsigned NOT NULL',
            'person_id bigint(20) unsigned NOT NULL',
            'date date NOT NULL',
            'time time NOT NULL',
            'registry varchar(20) NOT NULL',
        ];

        $keys = [
            'PRIMARY KEY  (id)',
            'KEY entity_date (entity_id, date)',
            'KEY person_id (person_id)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public static function is_valid_date($date): bool {
        $parsed = DateTime::createFromFormat('Y-m-d', (string) $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }

    public static function normalize_time($time): string {
        $time = sanitize_text_field((string) ($time ?? ''));

        foreach (['H:i:s', 'H:i'] as $format) {
            $parsed = DateTime::createFromFormat($format, $time);
            if ($parsed && $parsed->format($format) === $time) {
                return $parsed->format('H:i:s');
            }
        }

        return '';
    }

    public function is_allowed_registry($registry): bool {
        return in_array(self::normalize_key($registry), $this->allowed_registry, true);
    }

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field((string) $id);
    }

    public function set_entity_id($entity_id): void {
        $this->entity_id = (int) sanitize_text_field((string) $entity_id);
    }

    public function set_person_id($person_id): void {
        $this->person_id = (int) sanitize_text_field((string) $person_id);
    }

    public function set_date($date): void {
        $sanit_date = sanitize_text_field((string) ($date ?? ''));
        if (self::is_valid_date($sanit_date)) {
            $this->date = $sanit_date;
        }
    }

    public function set_time($time): void {
        $normalized = self::normalize_time($time);
        if ($normalized) {
            $this->time = $normalized;
        }
    }

    public function set_registry($registry): void {
        $sanit_registry = self::normalize_key($registry);
        if ($this->is_allowed_registry($sanit_registry)) {
            $this->registry = $sanit_registry;
        }
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;
            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            }
        }
    }

    public static function build_from_db(object|array $row): EntityPersonLog {
        $log = new EntityPersonLog();
        $log->fill_from_array((array) $row);
        return $log;
    }

    public function is_valid(): bool {
        return $this->entity_id > 0
            && $this->person_id > 0
            && $this->date !== ''
            && $this->time !== ''
            && $this->is_allowed_registry($this->registry);
    }

    public function save(): bool {
        if (!$this->is_valid()) {
            return false;
        }

        $data = [
            'entity_id' => $this->entity_id,
            'person_id' => $this->person_id,
            'date'      => $this->date,
            'time'      => $this->time,
            'registry'  => $this->registry,
        ];
        $format = ['%d', '%d', '%s', '%s', '%s'];

        if ($this->id) {
            return DatabaseManager::update(
                self::TABLE_NAME,
                $data,
                ['id' => $this->id],
                $format,
                ['%d']
            );
        }

        $insert_id = DatabaseManager::insert(self::TABLE_NAME, $data, $format);

        if ($insert_id === false) {
            return false;
        }

        $this->set_id($insert_id);
        return true;
    }

    public function get_by_id(int $id): ?self {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE id = %d",
            [$id]
        );

        return $row ? self::build_from_db($row) : null;
    }

    public function get_logs_by_entity(int $entity_id, array $filters = []): array {
        $log_table = self::get_table_name();
        $person_table = Person::get_table_name();

        $where_clauses = ['l.entity_id = %d'];
        $values = [$entity_id];

        // Optional filters: only the valid ones that were sent are applied
        if (!empty($filters['date']) && self::is_valid_date($filters['date'])) {
            $where_clauses[] = 'l.date = %s';
            $values[] = $filters['date'];
        }
        if (!empty($filters['start_date']) && self::is_valid_date($filters['start_date'])) {
            $where_clauses[] = 'l.date >= %s';
            $values[] = $filters['start_date'];
        }
        if (!empty($filters['end_date']) && self::is_valid_date($filters['end_date'])) {
            $where_clauses[] = 'l.date <= %s';
            $values[] = $filters['end_date'];
        }
        if (!empty($filters['person_id'])) {
            $where_clauses[] = 'l.person_id = %d';
            $values[] = (int) $filters['person_id'];
        }
        if (!empty($filters['registry'])) {
            $registry = self::normalize_key($filters['registry']);
            if ($this->is_allowed_registry($registry)) {
                $where_clauses[] = 'l.registry = %s';
                $values[] = $registry;
            }
        }

        $where_sql = implode(' AND ', $where_clauses);

        $query = "
            SELECT
                l.id,
                l.entity_id,
                l.person_id,
                l.date,
                l.time,
                l.registry,
                p.name
            FROM {$log_table} l
            LEFT JOIN {$person_table} p
                ON l.person_id = p.id
            WHERE {$where_sql}
            ORDER BY l.date DESC, l.time DESC, p.name ASC
        ";

        return DatabaseManager::get_results($query, $values) ?: [];
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $id = $request->get_param('id');
        $entity_id = $request->get_param('entity_id');

        if (!$entity_id) {
            return $this->error_response('Parâmetros inválidos: entity_id é obrigatório', 400);
        }

        if ($id) {
            $log = $this->get_by_id((int) $id);
            if ($log && $log->entity_id === (int) $entity_id) {
                return $this->success_response($log);
            }
            return $this->error_response('Registro não encontrado', 404);
        }

        $filters = [
            'date'       => sanitize_text_field((string) $request->get_param('date')),
            'start_date' => sanitize_text_field((string) $request->get_param('start_date')),
            'end_date'   => sanitize_text_field((string) $request->get_param('end_date')),
            'person_id'  => $request->get_param('person_id'),
            'registry'   => $request->get_param('registry'),
        ];

        return $this->success_response(
            $this->get_logs_by_entity((int) $entity_id, $filters)
        );
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params() ?? [];

        $log = new EntityPersonLog();
        $log->set_entity_id($request->get_param('entity_id') ?? ($data['entity_id'] ?? 0));
        $log->set_person_id($data['person_id'] ?? 0);
        $log->set_date($data['date'] ?? current_time('Y-m-d'));
        $log->set_time($data['time'] ?? current_time('H:i:s'));
        $log->set_registry($data['registry'] ?? '');

        if (!$log->is_valid()) {
            return $this->error_response(
                'Dados inválidos: entity_id, person_id, data (AAAA-MM-DD), hora (HH:MM) e registro (' . implode(' ou ', $this->allowed_registry) . ') são obrigatórios',
                400
            );
        }

        if ($log->save()) {
            return $this->success_response($log);
        }

        return $this->error_response('Não foi possível salvar o registro', 500);
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params() ?? [];
        $id = (int) ($request->get_param('id') ?? ($data['id'] ?? 0));
        $entity_id = (int) ($request->get_param('entity_id') ?? ($data['entity_id'] ?? 0));

        if (!$id || !$entity_id) {
            return $this->error_response('Dados inválidos: id e entity_id são obrigatórios', 400);
        }

        $log = $this->get_by_id($id);
        if (!$log || $log->entity_id !== $entity_id) {
            return $this->error_response('Registro não encontrado', 404);
        }

        if (isset($data['date']) && !self::is_valid_date($data['date'])) {
            return $this->error_response('Data inválida, use AAAA-MM-DD', 400);
        }
        if (isset($data['time']) && !self::normalize_time($data['time'])) {
            return $this->error_response('Hora inválida, use HH:MM', 400);
        }
        if (isset($data['registry']) && !$this->is_allowed_registry($data['registry'])) {
            return $this->error_response('Registro inválido, use ' . implode(' ou ', $this->allowed_registry), 400);
        }

        // entity_id, person_id and id are kept from the stored record
        $log->fill_from_array(array_intersect_key(
            $data,
            array_flip(['date', 'time', 'registry'])
        ));

        if ($log->save()) {
            return $this->success_response($log);
        }

        return $this->error_response('Não foi possível atualizar o registro', 500);
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params() ?? [];
        $id = (int) ($request->get_param('id') ?? ($data['id'] ?? 0));
        $entity_id = (int) ($request->get_param('entity_id') ?? ($data['entity_id'] ?? 0));

        if (!$id || !$entity_id) {
            return $this->error_response('Dados inválidos: id e entity_id são obrigatórios', 400);
        }

        $result = DatabaseManager::delete(
            self::TABLE_NAME,
            ['id' => $id, 'entity_id' => $entity_id],
            ['%d', '%d']
        );

        if ($result !== false && $result > 0) {
            return $this->success_response('Registro excluído com sucesso');
        }

        return $this->error_response('Não foi possível excluir o registro', 500);
    }

}
