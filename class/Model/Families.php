<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Response;
use WP_REST_Request;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Families extends Base\Model {

    public const TABLE_NAME = 'families';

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
            'year int(4) NOT NULL',
            'period tinyint(2) NOT NULL',
            'name varchar(255) NOT NULL',
            'cpf varchar(20) NOT NULL',
            'phone varchar(20) NOT NULL',
            'birth_date varchar(20) NOT NULL DEFAULT \'\'',
            'notes text',
            'addr_cep varchar(10) NOT NULL',
            'addr_number int(11) NOT NULL',
            'addr_compl varchar(100) NOT NULL DEFAULT \'\'',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY  (id)',
            'KEY cpf (cpf)',
            'KEY phone (phone)',
            'KEY year_period (year, period)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function search_family(array $search, string $relation = 'AND'): ?array {
        if (empty($search)) {
            return null;
        }

        $table_name = self::get_table_name();
        $relation = strtoupper($relation) === 'OR' ? 'OR' : 'AND';
        $where_clauses = [];
        $values = [];

        foreach ($search as $field_name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            switch ($field_name) {
                case 'id':
                    $where_clauses[] = 'id = %d';
                    $values[] = (int) $value;
                    break;
                case 'name':
                    $where_clauses[] = 'name LIKE %s';
                    $values[] = '%' . DatabaseManager::esc_like(sanitize_text_field($value)) . '%';
                    break;
                case 'year':
                    $where_clauses[] = 'year = %d';
                    $values[] = (int) $value;
                    break;
                case 'period':
                    $where_clauses[] = 'period = %d';
                    $values[] = (int) $value;
                    break;
                case 'cpf':
                    $sanit_cpf = strtoupper(sanitize_text_field($value));
                    $sanit_cpf = preg_replace('/[^A-Z0-9]/', '', $sanit_cpf);
                    $where_clauses[] = 'cpf = %s';
                    $values[] = $sanit_cpf;
                    break;
                case 'phone':
                    $sanit_phone = preg_replace('/[^0-9]/', '', sanitize_text_field($value));
                    $where_clauses[] = 'phone = %s';
                    $values[] = $sanit_phone;
                    break;
                case 'birth_date':
                    $where_clauses[] = 'birth_date = %s';
                    $values[] = sanitize_text_field($value);
                    break;
                case 'addr_cep':
                    $sanit_cep = preg_replace('/[^0-9]/', '', sanitize_text_field($value));
                    $where_clauses[] = 'addr_cep = %s';
                    $values[] = $sanit_cep;
                    break;
                case 'addr_number':
                    $where_clauses[] = 'addr_number = %d';
                    $values[] = (int) $value;
                    break;
                case 'addr_compl':
                    $where_clauses[] = 'addr_compl = %s';
                    $values[] = sanitize_text_field($value);
                    break;
                case 'notes':
                    $where_clauses[] = 'notes LIKE %s';
                    $values[] = '%' . DatabaseManager::esc_like(sanitize_text_field($value)) . '%';
                    break;
            }
        }

        if (empty($where_clauses)) {
            return null;
        }

        $where_sql = implode(" {$relation} ", $where_clauses);
        $query = "SELECT * FROM {$table_name} WHERE {$where_sql} ORDER BY id DESC";

        $rows = DatabaseManager::get_results($query, $values);

        if (empty($rows)) {
            return null;
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = (array) Family::build_from_db($row);
        }

        return $result;
    }

    private function build_search_array( WP_REST_Request $request ): array {
        $family = new Family();
        $attributes = $family->get_attributes();
        $search = [];

        foreach ($attributes as $field_name) {
            $value = $request->get_param($field_name);

            if ( $value === null || $value === '') continue;

            $search[$field_name] = $value;
        };

        return $search;
    }

    public function get( WP_REST_Request $request ): WP_REST_Response {

        $search = $this->build_search_array($request);

        if (empty($search)){
            return $this->error_response('Dados inválidos', 400);
        };

        $families = $this->search_family($search);

        if ($families) {
            return $this->success_response($families);
        } else {
            return $this->error_response('Nenhuma familia encontrada', 404);
        };
    }

    public function post( WP_REST_Request $request ): WP_REST_Response {
        $new_family = $request['newFamily'];

        if(!$new_family){
            return $this->error_response('Dados inválidos', 400);
        };

        $family = new Family();

        $family->fill_from_array($new_family);

        // Pesquisa por dados pessoais (CPF ou Telefone)
        $search = [
            'cpf' => $family->cpf,
            'phone' => $family->phone
        ];
        $existing_family = $this->search_family( $search, 'OR' );
        if ($existing_family){
            return $this->error_response('Família já cadastrada');
        };

        // Pesquisa por endereço completo
        $search = [
            'addr_cep' => $family->addr_cep,
            'addr_number' => $family->addr_number,
            'addr_compl' => $family->addr_compl,
        ];
        $existing_family = $this->search_family( $search, 'AND' );
        if ($existing_family){
            return $this->error_response('Família já cadastrada');
        };

        if ( $family->save() ){
            return $this->success_response($family);
        } else {
            return $this->error_response('Não foi possível salvar');
        };
    }

    public function delete( WP_REST_Request $request ): WP_REST_Response {
        $family_id = $request['id'];

        if(!$family_id){
            return $this->error_response('Faltou informar a família', 400);
        };

        $family_id = (int) $family_id;

        // Delete associated dependants first
        DatabaseManager::delete(FamilyDependant::TABLE_NAME, ['family_id' => $family_id], ['%d']);

        // Delete family
        $response = DatabaseManager::delete(self::TABLE_NAME, ['id' => $family_id], ['%d']);

        if ($response !== false && $response > 0){
            return $this->success_response();
        } else {
            return $this->error_response('Não foi possível deletar');
        };

    }

    public function put( WP_REST_Request $request ): WP_REST_Response {
        $updated_family = $request['updatedFamily'];

        if(!$updated_family || empty($updated_family['id'])){
            return $this->error_response('Dados inválidos', 400);
        };

        $family = Family::get_by_id((int) $updated_family['id']);

        if($family == null){
            return $this->error_response('Dados inválidos', 400);
        };

        $family->fill_from_array($updated_family);

        if ( $family->save() ){
            return $this->success_response($family);
        } else {
            return $this->error_response('Não foi possível salvar');
        };
    }

}
