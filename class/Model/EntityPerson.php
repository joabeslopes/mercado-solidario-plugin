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

    public int $id;
    public int $person_id;
    public int $entity_id;
    public string $status = 'planned';
    public string $notes = '';

    private array $allowed_status = ['planned', 'active', 'completed', 'inactive'];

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
            'person_id bigint(20) unsigned NOT NULL',
            'entity_id bigint(20) unsigned NOT NULL',
            'status varchar(20) NOT NULL DEFAULT \'planned\'',
            'notes text',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY  (id)',
            'UNIQUE KEY person_entity (person_id, entity_id)',
            'KEY person_id (person_id)',
            'KEY entity_id (entity_id)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field((string) $id);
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
            $sanit_status = 'planned';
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

        $entity_person->set_id($id);

        $attributes = $entity_person->get_attributes();

        foreach ($attributes as $key){
            if ($key == 'id'){
                continue;
            };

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

        $data = [
            'person_id' => $this->person_id,
            'entity_id' => $this->entity_id,
            'status'    => $this->status ?? 'planned',
            'notes'     => $this->notes ?? '',
        ];

        $format = ['%d', '%d', '%s', '%s'];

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
            "SELECT * FROM {$table_name} WHERE person_id = %d ORDER BY id ASC",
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

    public function update_status(int $person_id, int $entity_id, string $status): bool {
        if (!in_array($status, $this->allowed_status)) {
            return false;
        }

        return DatabaseManager::update(
            self::TABLE_NAME,
            ['status' => $status],
            ['person_id' => $person_id, 'entity_id' => $entity_id],
            ['%s'],
            ['%d', '%d']
        );
    }

    public function update_notes(int $person_id, int $entity_id, string $notes): bool {
        return DatabaseManager::update(
            self::TABLE_NAME,
            ['notes' => sanitize_text_field($notes)],
            ['person_id' => $person_id, 'entity_id' => $entity_id],
            ['%s'],
            ['%d', '%d']
        );
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $person_id = $request->get_param('person_id');
        $entity_id = $request->get_param('entity_id');
        $persons = [];

        if ($person_id && $entity_id) {
            $result = $this->get_by_person_and_entity((int) $person_id, (int) $entity_id);
            $persons = $result ? (array) $result : [];
        } elseif ($person_id) {
            $persons = $this->get_by_person((int) $person_id);
        } else {
            return $this->error_response('Parâmetros inválidos', 400);
        };

        if ($persons){
            return $this->success_response($persons);
        } else {
            return $this->error_response('Relação não encontrada', 404);
        };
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
        $entity_person->set_status($data['status'] ?? 'planned');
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
        $person_id = $request->get_param('person_id');
        $entity_id = $request->get_param('entity_id');

        if (!$person_id || !$entity_id) {
            return $this->error_response('Dados inválidos: person_id e entity_id são obrigatórios', 400);
        }

        $person_id = (int) $person_id;
        $entity_id = (int) $entity_id;

        $result = DatabaseManager::delete(
            self::TABLE_NAME,
            ['person_id' => $person_id, 'entity_id' => $entity_id],
            ['%d', '%d']
        );

        if ($result !== false && $result > 0) {
            return $this->success_response('Relação excluída com sucesso');
        } else {
            return $this->error_response('Não foi possível excluir a relação', 500);
        }
    }

}
