<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Response;
use WP_REST_Request;
use WP_Post;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class FamilyDependant extends Base\Model {

    public int $id;
    public string $name;
    public int $family_id;
    public string $birth_date = '';
    public string $relation = '';

    public static function get_table_name(): string {
        return DatabaseManager::get_dependants_table_name();
    }

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field((string) $id);
    }

    public function set_name($name): void {
        $this->name = sanitize_text_field($name ?? '');
    }

    public function set_family_id($family_id): void {
        $this->family_id = (int) sanitize_text_field((string) $family_id);
    }

    public function set_birth_date($birth_date): void {
        $this->birth_date = sanitize_text_field($birth_date ?? '');
    }

    public function set_relation($relation): void {
        $this->relation = sanitize_text_field($relation ?? '');
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;

            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            };
        };
    }

    public static function build_from_db(object|array $row): FamilyDependant {
        $dependant = new FamilyDependant();
        $dependant->fill_from_array((array) $row);
        return $dependant;
    }

    public static function build_from_post(WP_Post $post): FamilyDependant {
        $dependant = new FamilyDependant();
        $id = $post->ID;

        $dependant->set_id($id);
        $dependant->set_name($post->post_title);

        $attributes = $dependant->get_attributes();

        foreach ($attributes as $key){
            if ($key == 'id' || $key == 'name'){
                continue;
            };

            $method_name = 'set_' . $key;
            if (method_exists($dependant, $method_name)) {
                $dependant->$method_name(get_post_meta($id, $key, true));
            };
        };

        return $dependant;
    }

    public function save(): bool {
        if (!isset($this->name) || $this->name === '' || empty($this->family_id)) {
            return false;
        }

        global $wpdb;
        $table_name = self::get_table_name();

        $data = [
            'family_id'  => $this->family_id,
            'name'       => $this->name,
            'birth_date' => $this->birth_date ?? '',
            'relation'   => $this->relation ?? '',
        ];

        $format = ['%d', '%s', '%s', '%s'];

        if (isset($this->id) && $this->id > 0) {
            $result = $wpdb->update(
                $table_name,
                $data,
                ['id' => $this->id],
                $format,
                ['%d']
            );

            return $result !== false;
        } else {
            $result = $wpdb->insert(
                $table_name,
                $data,
                $format
            );

            if ($result !== false) {
                $this->set_id($wpdb->insert_id);
                return true;
            }
        }

        return false;
    }

    public function get_by_family(int $family_id): array {
        global $wpdb;
        $table_name = self::get_table_name();

        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table_name} WHERE family_id = %d ORDER BY id ASC", $family_id),
            \ARRAY_A
        );

        $result = [];
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $result[] = self::build_from_db($row);
            }
        }

        return $result;
    }

    public function get_by_id(int $id): ?self {
        global $wpdb;
        $table_name = self::get_table_name();

        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $id),
            \ARRAY_A
        );

        if ($row) {
            return self::build_from_db($row);
        }

        return null;
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $dependant_id = $request->get_param('dependant_id');

        if ($dependant_id) {
            $dependant = $this->get_by_id((int) $dependant_id);
            if ($dependant) {
                if ($family_id && $dependant->family_id != (int) $family_id) {
                    return $this->error_response('Dependente não pertence a esta família', 403);
                }
                return $this->success_response($dependant);
            }
            return $this->error_response('Dependente não encontrado', 404);
        }

        if ($family_id) {
            $dependants = $this->get_by_family((int) $family_id);
            return $this->success_response($dependants);
        }

        return $this->error_response('family_id é obrigatório', 400);
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $data = $request->get_params();

        if (!$family_id) {
            return $this->error_response('family_id é obrigatório', 400);
        }

        if (!isset($data['name']) || !isset($data['birth_date'])) {
            return $this->error_response('Nome e nascimento são obrigatórios', 400);
        }

        $dependant = new FamilyDependant();
        $dependant->set_family_id((int) $family_id);
        $dependant->set_name($data['name']);
        $dependant->set_birth_date($data['birth_date']);
        $dependant->set_relation($data['relation'] ?? '');

        if ($dependant->save()) {
            return $this->success_response($dependant);
        } else {
            return $this->error_response('Não foi possível salvar o dependente', 500);
        }
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $dependant_id = $request->get_param('dependant_id');
        $data = $request->get_params();

        if (!$dependant_id) {
            return $this->error_response('dependant_id é obrigatório', 400);
        }

        $dependant = $this->get_by_id((int) $dependant_id);
        if (!$dependant) {
            return $this->error_response('Dependente não encontrado', 404);
        }

        if ($family_id && $dependant->family_id != (int) $family_id) {
            return $this->error_response('Dependente não pertence a esta família', 403);
        }

        if (isset($data['name'])) {
            $dependant->set_name($data['name']);
        }
        if (isset($data['birth_date'])) {
            $dependant->set_birth_date($data['birth_date']);
        }
        if (isset($data['relation'])) {
            $dependant->set_relation($data['relation']);
        }

        if ($dependant->save()) {
            return $this->success_response($dependant);
        } else {
            return $this->error_response('Não foi possível atualizar o dependente', 500);
        }
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $dependant_id = $request->get_param('dependant_id');

        if (!$dependant_id) {
            return $this->error_response('dependant_id é obrigatório', 400);
        }

        $dependant = $this->get_by_id((int) $dependant_id);
        if (!$dependant) {
            return $this->error_response('Dependente não encontrado', 404);
        }

        if ($family_id && $dependant->family_id != (int) $family_id) {
            return $this->error_response('Dependente não pertence a esta família', 403);
        }

        global $wpdb;
        $table_name = self::get_table_name();
        $result = $wpdb->delete($table_name, ['id' => (int) $dependant_id], ['%d']);

        if ($result !== false && $result > 0) {
            return $this->success_response('Dependente excluído com sucesso');
        } else {
            return $this->error_response('Não foi possível excluir o dependente', 500);
        }
    }

}
