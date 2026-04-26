<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use WP_REST_Response;
use WP_REST_Request;
use WP_Query;
use WP_Post;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityFamily extends Base\Model {

    public int $id;
    public int $family_id;
    public int $entity_id;
    public string $status;
    public string $notes;

    private array $allowed_status = ['planned', 'active', 'completed', 'inactive'];

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field($id);
    }

    public function set_family_id($family_id): void {
        $this->family_id = (int) sanitize_text_field($family_id);
    }

    public function set_entity_id($entity_id): void {
        $this->entity_id = (int) sanitize_text_field($entity_id);
    }

    public function set_status($status): void {
        $sanit_status = sanitize_text_field($status);
        if (!$sanit_status){
            $sanit_status = 'planned';
        };

        if (in_array($sanit_status, $this->allowed_status)) {
            $this->status = $sanit_status;
        };
    }

    public function set_notes($notes): void {
        $this->notes = sanitize_text_field($notes);
    }

    public function save(): bool {
        $post_id = wp_insert_post([
            'post_type' => Controller\EntityFamily::$post_type,
            'post_title' => "{$this->family_id}_{$this->entity_id}",
            'post_status' => 'publish',
        ]);

        if ($post_id) {
            $this->id = $post_id;

            $attributes = $this->get_attributes();

            foreach ($attributes as $key){
                if ($key == 'id'){
                    continue;
                };
                update_post_meta($post_id, $key, $this->$key);
            }

            return true;
        }

        return false;
    }

    public static function build_from_post(WP_Post $post): EntityFamily {
        $entity_family = new EntityFamily();
        $id = $post->ID;

        $entity_family->set_id($id);

        $attributes = $entity_family->get_attributes();

        foreach ($attributes as $key){
            if ($key == 'id'){
                continue;
            };

            $method_name = 'set_' . $key;
            if (method_exists($entity_family, $method_name)) {
                $entity_family->$method_name(get_post_meta($id, $key, true));
            };
        };

        return $entity_family;
    }

    public function get_by_family_and_entity(int $family_id, int $entity_id): ?self {
        $query = new WP_Query([
            'post_type' => Controller\EntityFamily::$post_type,
            'meta_query' => [
                [
                    'key' => 'family_id',
                    'value' => $family_id,
                    'compare' => '='
                ],
                [
                    'key' => 'entity_id',
                    'value' => $entity_id,
                    'compare' => '='
                ]
            ]
        ]);

        if ($query->have_posts()) {
            $post = $query->get_posts()[0];
            $entity_family = self::build_from_post($post);

            return $entity_family;
        }

        return null;
    }

    public function get_by_family(int $family_id): array {
        $query = new WP_Query([
            'post_type' => Controller\EntityFamily::$post_type,
            'meta_query' => [
                [
                    'key' => 'family_id',
                    'value' => $family_id,
                    'compare' => '='
                ]
            ]
        ]);

        $result = [];
        if ($query->have_posts()) {
            foreach ($query->posts as $post) {
                $entity_family = self::build_from_post($post);
                $result[] = $entity_family;
            }
        }
        
        return $result;
    }

    public function update_status(int $family_id, int $entity_id, string $status): bool {
        $entity_family = $this->get_by_family_and_entity($family_id, $entity_id);
        
        if ($entity_family) {
            update_post_meta($entity_family->id, 'status', $status);
            return true;
        }

        return false;
    }

    public function update_notes(int $family_id, int $entity_id, string $notes): bool {
        $entity_family = $this->get_by_family_and_entity($family_id, $entity_id);
        
        if ($entity_family) {
            update_post_meta($entity_family->id, 'notes', $notes);
            return true;
        }
        
        return false;
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $entity_id = $request->get_param('entity_id');
        $families = [];

        if ($family_id && $entity_id) {
            $families = (array) $this->get_by_family_and_entity($family_id, $entity_id);
        } elseif ($family_id) {
            $families = $this->get_by_family($family_id);
        } else {
            return $this->error_response('Parâmetros inválidos', 400);
        };

        if ($families){
            return $this->success_response($families);
        } else {
            return $this->error_response('Relação não encontrada', 404);
        };
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_params();
        
        if (!isset($data['family_id']) || !isset($data['entity_id'])) {
            return $this->error_response('Dados inválidos: family_id e entity_id são obrigatórios', 400);
        }

        $family_id = $data['family_id'];
        $entity_id = $data['entity_id'];

        if ($this->get_by_family_and_entity($family_id, $entity_id)){
            return $this->error_response('Relação já existe', 500);
        }

        $entity_family = new EntityFamily();

        $entity_family->set_family_id($family_id);
        $entity_family->set_entity_id($family_id);
        $entity_family->set_status($data['status']);
        $entity_family->set_notes($data['notes']);

        if ($entity_family->save()) {
            return $this->success_response($entity_family);
        } else {
            return $this->error_response('Não foi possível salvar a relação', 500);
        }
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_params();
        
        if (!isset($data['family_id']) || !isset($data['entity_id'])) {
            return $this->error_response('Dados inválidos: family_id e entity_id são obrigatórios', 400);
        }

        $entity_family = new EntityFamily();

        if (isset($data['status'])) {
            if ($entity_family->update_status($data['family_id'], $data['entity_id'], $data['status'])) {
                return $this->success_response('Status atualizado com sucesso');
            } else {
                return $this->error_response('Não foi possível atualizar o status', 500);
            }
        }
        
        if (isset($data['notes'])) {
            if ($entity_family->update_notes($data['family_id'], $data['entity_id'], $data['notes'])) {
                return $this->success_response('Observações atualizadas com sucesso');
            } else {
                return $this->error_response('Não foi possível atualizar as observações', 500);
            }
        }
        
        return $this->error_response('Nenhum dado válido fornecido para atualização', 400);
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $entity_id = $request->get_param('entity_id');

        if (!$family_id || !$entity_id) {
            return $this->error_response('Dados inválidos: family_id e entity_id são obrigatórios', 400);
        }

        $entity_family = $this->get_by_family_and_entity($family_id, $entity_id);

        if ($entity_family) {
            wp_delete_post($entity_family->id, true);
            return $this->success_response('Relação excluída com sucesso');
        } else {
            return $this->error_response('Não foi possível excluir a relação', 500);
        };

    }

}
