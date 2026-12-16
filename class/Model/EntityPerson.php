<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Response;
use WP_REST_Request;
use WP_Post;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityPerson extends Base\Model {

    public const TABLE_NAME = 'entity_person';

    public int $person_id;
    public int $entity_id;
    public string $status = 'planejado';
    public string $notes = '';

    private array $allowed_status = ['planejado', 'ativo', 'concluido', 'inativo'];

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
            'entity_id bigint(20) unsigned NOT NULL',
            'person_id bigint(20) unsigned NOT NULL',
            'status varchar(20) NOT NULL DEFAULT \'planejado\'',
            'notes text',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY (entity_id, person_id)',
            'KEY person_id (person_id)',
            'KEY entity_id (entity_id)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function set_person_id($person_id): void {
        $this->person_id = (int) sanitize_text_field((string) $person_id);
    }

    public function set_entity_id($entity_id): void {
        $this->entity_id = (int) sanitize_text_field((string) $entity_id);
    }

    public function set_status($status): void {
        $sanit_status = sanitize_text_field($status ?? '');
        if (!$sanit_status){
            $sanit_status = 'planejado';
        };

        if (in_array($sanit_status, $this->allowed_status)) {
            $this->status = $sanit_status;
        };
    }

    public function set_notes($notes): void {
        $this->notes = sanitize_text_field($notes ?? '');
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;
            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            }
        }
    }

    public static function build_from_db(object|array $row): EntityPerson {
        $entity_person = new EntityPerson();
        $entity_person->fill_from_array((array) $row);
        return $entity_person;
    }

    public static function build_from_post(WP_Post $post): EntityPerson {
        $entity_person = new EntityPerson();
        $id = $post->ID;

        $attributes = $entity_person->get_attributes();

        foreach ($attributes as $key){
            $method_name = 'set_' . $key;
            if (method_exists($entity_person, $method_name)) {
                $entity_person->$method_name(get_post_meta($id, $key, true));
            };
        };

        return $entity_person;
    }

    public function save(): bool {
        if (empty($this->person_id) || empty($this->entity_id)) {
            return false;
        }

        $existing = $this->get_by_person_and_entity($this->person_id, $this->entity_id);

        if ($existing) {
            return DatabaseManager::update(
                self::TABLE_NAME,
                [
                    'status' => $this->status ?? 'planejado',
                    'notes'  => $this->notes ?? '',
                ],
                ['entity_id' => $this->entity_id, 'person_id' => $this->person_id],
                ['%s', '%s'],
                ['%d', '%d']
            ) !== false;
        } else {
            $data = [
                'entity_id' => $this->entity_id,
                'person_id' => $this->person_id,
                'status'    => $this->status ?? 'planejado',
                'notes'     => $this->notes ?? '',
            ];

            $format = ['%d', '%d', '%s', '%s'];

            return DatabaseManager::insert(
                self::TABLE_NAME,
                $data,
                $format
            ) !== false;
        }
    }

    public function get_by_person_and_entity(int $person_id, int $entity_id): ?self {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE person_id = %d AND entity_id = %d",
            [$person_id, $entity_id]
        );

        if ($row) {
            return self::build_from_db($row);
        }

        return null;
    }

    public function get_by_person(int $person_id): array {
        $table_name = self::get_table_name();
        $rows = DatabaseManager::get_results(
            "SELECT * FROM {$table_name} WHERE person_id = %d ORDER BY created_at ASC",
            [$person_id]
        );

        $result = [];
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $result[] = self::build_from_db($row);
            }
        }

        return $result;
    }

    public function get_by_entity(int $entity_id): array {
        $table_name = self::get_table_name();
        $rows = DatabaseManager::get_results(
            "SELECT * FROM {$table_name} WHERE entity_id = %d ORDER BY created_at ASC",
            [$entity_id]
        );

        $result = [];
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $result[] = self::build_from_db($row);
            }
        }

        return $result;
    }

    public function get_persons_by_entity(int $entity_id, array $filters = []): array {
        $entity_person_table = self::get_table_name();
        $family_person_table = FamilyPerson::get_table_name();
        $family_table = Family::get_table_name();
        $person_table = Person::get_table_name();

        $where_clauses = ['ep.entity_id = %d'];
        $values = [$entity_id];

        // Optional filters: only the ones that were sent are applied
        if (!empty($filters['year'])) {
            $where_clauses[] = 'f.year = %d';
            $values[] = (int) $filters['year'];
        }
        if (!empty($filters['period'])) {
            $where_clauses[] = 'f.period = %d';
            $values[] = (int) $filters['period'];
        }
        if (!empty($filters['status'])) {
            $status = sanitize_text_field($filters['status']);
            if (in_array($status, $this->allowed_status)) {
                $where_clauses[] = 'ep.status = %s';
                $values[] = $status;
            }
        }
        // Person filters, same matching rules as Family::search_family
        if (!empty($filters['name'])) {
            $where_clauses[] = 'p.name LIKE %s';
            $values[] = '%' . DatabaseManager::esc_like(sanitize_text_field($filters['name'])) . '%';
        }
        if (!empty($filters['cpf'])) {
            $sanit_cpf = strtoupper(sanitize_text_field($filters['cpf']));
            $sanit_cpf = preg_replace('/[^A-Z0-9]/', '', $sanit_cpf);
            if ($sanit_cpf !== '') {
                $where_clauses[] = 'p.cpf = %s';
                $values[] = $sanit_cpf;
            }
        }
        if (!empty($filters['phone'])) {
            $sanit_phone = preg_replace('/[^0-9]/', '', sanitize_text_field($filters['phone']));
            if ($sanit_phone !== '') {
                $where_clauses[] = 'p.phone = %s';
                $values[] = $sanit_phone;
            }
        }

        $where_sql = implode(' AND ', $where_clauses);

        $query = "
            SELECT
                fp.family_id,
                f.year AS family_year,
                f.period AS family_period,
                p.name,
                p.cpf,
                p.phone,
                p.birth_date,
                ep.status,
                ep.notes,
                p.id AS person_id
            FROM {$entity_person_table} ep
            JOIN {$family_person_table} fp
                ON ep.person_id = fp.person_id
            JOIN {$family_table} f
                ON fp.family_id = f.id
            JOIN {$person_table} p
                ON fp.person_id = p.id
            WHERE {$where_sql}
            ORDER BY fp.family_id DESC, p.name ASC
        ";

        return DatabaseManager::get_results($query, $values) ?: [];
    }

    public function update_status(int $person_id, int $entity_id, string $status): bool {
        if (!in_array($status, $this->allowed_status)) {
            return false;
        }

        return DatabaseManager::update(
            self::TABLE_NAME,
            ['status' => $status],
            ['entity_id' => $entity_id, 'person_id' => $person_id],
            ['%s'],
            ['%d', '%d']
        ) !== false;
    }

    public function update_notes(int $person_id, int $entity_id, string $notes): bool {
        return DatabaseManager::update(
            self::TABLE_NAME,
            ['notes' => sanitize_text_field($notes)],
            ['entity_id' => $entity_id, 'person_id' => $person_id],
            ['%s'],
            ['%d', '%d']
        ) !== false;
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $person_id = $request->get_param('person_id');
        $entity_id = $request->get_param('entity_id');

        if ($person_id && $entity_id) {
            $result = $this->get_by_person_and_entity((int) $person_id, (int) $entity_id);
            if ($result) {
                return $this->success_response($result);
            }
            return $this->error_response('Relação não encontrada', 404);
        } elseif ($person_id) {
            $persons = $this->get_by_person((int) $person_id);
            return $this->success_response($persons);
        } elseif ($entity_id) {
            $filters = [
                'year'   => $request->get_param('year'),
                'period' => $request->get_param('period'),
                'status' => $request->get_param('status'),
                'name'   => $request->get_param('name'),
                'cpf'    => $request->get_param('cpf'),
                'phone'  => $request->get_param('phone'),
            ];
            $persons = $this->get_persons_by_entity((int) $entity_id, $filters);
            return $this->success_response($persons);
        } else {
            return $this->error_response('Parâmetros inválidos', 400);
        }
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();
        $person_id = $data['person_id'] ?? $request->get_param('person_id');
        $entity_id = $data['entity_id'] ?? $request->get_param('entity_id');

        if (!$person_id || !$entity_id) {
            return $this->error_response('Dados inválidos: person_id e entity_id são obrigatórios', 400);
        }

        $person_id = (int) $person_id;
        $entity_id = (int) $entity_id;

        if ($this->get_by_person_and_entity($person_id, $entity_id)){
            return $this->error_response('Relação já existe', 500);
        }

        $entity_person = new EntityPerson();

        $entity_person->set_person_id($person_id);
        $entity_person->set_entity_id($entity_id);
        $entity_person->set_status($data['status'] ?? 'planejado');
        $entity_person->set_notes($data['notes'] ?? '');

        if ($entity_person->save()) {
            return $this->success_response($entity_person);
        } else {
            return $this->error_response('Não foi possível salvar a relação', 500);
        }
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();
        $person_id = $request->get_param('person_id') ?? $data['person_id'] ?? null;
        $entity_id = $request->get_param('entity_id') ?? $data['entity_id'] ?? null;

        if (!$person_id || !$entity_id) {
            return $this->error_response('Dados inválidos: person_id e entity_id são obrigatórios', 400);
        }

        $person_id = (int) $person_id;
        $entity_id = (int) $entity_id;

        $existing = $this->get_by_person_and_entity($person_id, $entity_id);
        if (!$existing) {
            return $this->error_response('Relação não encontrada', 404);
        }

        if (isset($data['status'])) {
            if ($this->update_status($person_id, $entity_id, $data['status'])) {
                if (isset($data['notes'])) {
                    $this->update_notes($person_id, $entity_id, $data['notes']);
                }
                return $this->success_response('Relação atualizada com sucesso');
            } else {
                return $this->error_response('Não foi possível atualizar o status', 500);
            }
        }

        if (isset($data['notes'])) {
            if ($this->update_notes($person_id, $entity_id, $data['notes'])) {
                return $this->success_response('Observações atualizadas com sucesso');
            } else {
                return $this->error_response('Não foi possível atualizar as observações', 500);
            }
        }

        return $this->error_response('Nenhum dado válido fornecido para atualização', 400);
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();
        $person_id = $request->get_param('person_id') ?? ($data['person_id'] ?? null);
        $entity_id = $request->get_param('entity_id') ?? ($data['entity_id'] ?? null);

        if (!$person_id || !$entity_id) {
            return $this->error_response('Dados inválidos: person_id e entity_id são obrigatórios', 400);
        }

        $person_id = (int) $person_id;
        $entity_id = (int) $entity_id;

        $result = DatabaseManager::delete(
            self::TABLE_NAME,
            ['entity_id' => $entity_id, 'person_id' => $person_id],
            ['%d', '%d']
        );

        if ($result !== false && $result > 0) {
            return $this->success_response('Relação excluída com sucesso');
        } else {
            return $this->error_response('Não foi possível excluir a relação', 500);
        }
    }

}
