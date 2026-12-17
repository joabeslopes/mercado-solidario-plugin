<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Response;
use WP_REST_Request;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family extends Base\Model {

    public const TABLE_NAME = 'family';

    public int $id;
    public int $year;
    public int $period;
    public string $notes = '';
    public string $addr_cep;
    public int $addr_number;
    public string $addr_compl = '';

    public function __construct() {
        new Person();
        register_activation_hook(
            MERCADO_SOLIDARIO_DIR . 'mercado-solidario.php',
            [$this, 'create_table']
        );
    }

    public static function get_table_name(): string {
        return DatabaseManager::get_table_name(self::TABLE_NAME);
    }

    public static function create_table(): void {
        Person::create_table();

        $columns = [
            'id bigint(20) unsigned NOT NULL auto_increment',
            'year int(4) NOT NULL',
            'period tinyint(2) NOT NULL',
            'notes text',
            'addr_cep varchar(10) NOT NULL',
            'addr_number int(11) NOT NULL',
            'addr_compl varchar(100)',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY (id)',
            'KEY year_period (year, period)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field((string) $id);
    }

    public function set_year($year): void {
        $this->year = (int) sanitize_text_field((string) $year);
    }

    public function set_period($period): void {
        $this->period = (int) sanitize_text_field((string) $period);
    }

    public function set_notes($notes): void {
        $this->notes = sanitize_text_field($notes ?? '');
    }

    public function set_addr_cep($cep): void {
        $this->addr_cep = preg_replace('/[^0-9]/', '', sanitize_text_field($cep ?? ''));
    }

    public function set_addr_number($addr_number): void {
        $this->addr_number = (int) sanitize_text_field((string) $addr_number);
    }

    public function set_addr_compl($addr_compl): void {
        $this->addr_compl = sanitize_text_field($addr_compl ?? '');
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;
            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            }
        }
    }

    public static function build_from_db(object|array $row): Family {
        $family = new Family();
        $family->fill_from_array((array) $row);
        return $family;
    }

    public static function get_by_id(int $id): ?Family {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE id = %d",
            [$id]
        );

        if (!$row) {
            return null;
        }

        return self::build_from_db($row);
    }

    public function save(): bool {
        if (empty($this->year) || empty($this->period) || !isset($this->addr_cep) || $this->addr_cep === '' || empty($this->addr_number)) {
            return false;
        }

        $data = [
            'year'        => $this->year,
            'period'      => $this->period,
            'notes'       => $this->notes ?? '',
            'addr_cep'    => $this->addr_cep,
            'addr_number' => $this->addr_number,
            'addr_compl'  => $this->addr_compl ?? '',
        ];

        $format = ['%d', '%d', '%s', '%s', '%d', '%s'];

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

    public function search_family(array $search, string $relation = 'AND'): ?array {
        if (empty($search)) {
            return null;
        }

        $table_name = self::get_table_name();
        $fp_table = FamilyPerson::get_table_name();
        $person_table = Person::get_table_name();

        $relation = strtoupper($relation) === 'OR' ? 'OR' : 'AND';
        $where_clauses = [];
        $values = [];

        foreach ($search as $field_name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            switch ($field_name) {
                case 'id':
                    $where_clauses[] = 'f.id = %d';
                    $values[] = (int) $value;
                    break;
                case 'year':
                    $where_clauses[] = 'f.year = %d';
                    $values[] = (int) $value;
                    break;
                case 'period':
                    $where_clauses[] = 'f.period = %d';
                    $values[] = (int) $value;
                    break;
                case 'addr_cep':
                    $sanit_cep = preg_replace('/[^0-9]/', '', sanitize_text_field($value));
                    $where_clauses[] = 'f.addr_cep = %s';
                    $values[] = $sanit_cep;
                    break;
                case 'addr_number':
                    $where_clauses[] = 'f.addr_number = %d';
                    $values[] = (int) $value;
                    break;
                case 'addr_compl':
                    $where_clauses[] = 'f.addr_compl = %s';
                    $values[] = sanitize_text_field($value);
                    break;
                case 'notes':
                    $where_clauses[] = 'f.notes LIKE %s';
                    $values[] = '%' . DatabaseManager::esc_like(sanitize_text_field($value)) . '%';
                    break;
                // Person fields match any family member, not only the Titular
                case 'name':
                    $where_clauses[] = "EXISTS (SELECT 1 FROM {$fp_table} fpm JOIN {$person_table} pm ON fpm.person_id = pm.id WHERE fpm.family_id = f.id AND pm.name LIKE %s)";
                    $values[] = '%' . DatabaseManager::esc_like(sanitize_text_field($value)) . '%';
                    break;
                case 'cpf':
                    $sanit_cpf = strtoupper(sanitize_text_field($value));
                    $sanit_cpf = preg_replace('/[^A-Z0-9]/', '', $sanit_cpf);
                    $where_clauses[] = "EXISTS (SELECT 1 FROM {$fp_table} fpm JOIN {$person_table} pm ON fpm.person_id = pm.id WHERE fpm.family_id = f.id AND pm.cpf = %s)";
                    $values[] = $sanit_cpf;
                    break;
                case 'phone':
                    $sanit_phone = preg_replace('/[^0-9]/', '', sanitize_text_field($value));
                    $where_clauses[] = "EXISTS (SELECT 1 FROM {$fp_table} fpm JOIN {$person_table} pm ON fpm.person_id = pm.id WHERE fpm.family_id = f.id AND pm.phone = %s)";
                    $values[] = $sanit_phone;
                    break;
            }
        }

        if (empty($where_clauses)) {
            return null;
        }

        $where_sql = implode(" {$relation} ", $where_clauses);
        
        // Join with Titular Person so each row returns the titular data
        $query = "
            SELECT f.*, p.name, p.cpf, p.phone, p.birth_date, p.id as person_id
            FROM {$table_name} f
            LEFT JOIN {$fp_table} fp ON f.id = fp.family_id AND fp.relation = %s
            LEFT JOIN {$person_table} p ON fp.person_id = p.id
            WHERE {$where_sql}
            ORDER BY f.id DESC
        ";

        // The titular placeholder in the JOIN comes before the WHERE placeholders
        $rows = DatabaseManager::get_results(
            $query,
            array_merge([FamilyPerson::RELATION_TITULAR], $values)
        );

        return !empty($rows) ? $rows : null;
    }

    private function build_search_array(WP_REST_Request $request): array {
        $allowed = ['id', 'year', 'period', 'notes', 'addr_cep', 'addr_number', 'addr_compl', 'name', 'cpf', 'phone'];
        $search = [];

        foreach ($allowed as $field_name) {
            $value = $request->get_param($field_name);
            if ($value !== null && $value !== '') {
                $search[$field_name] = $value;
            }
        }

        return $search;
    }

    public function get(WP_REST_Request $request): WP_REST_Response {
        $search = $this->build_search_array($request);

        if (empty($search)) {
            return $this->error_response('Parâmetros de busca insuficientes', 400);
        }

        $relation = $request->get_param('relation') ?: 'AND';
        $families = $this->search_family($search, $relation);

        if ($families) {
            return $this->success_response($families);
        } else {
            return $this->error_response('Nenhuma família encontrada', 404);
        }
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();
        $family_data = $data['newFamily'] ?? $data;

        // Check persons array
        $persons_data = $family_data['persons'] ?? [];
        if (empty($persons_data) || !is_array($persons_data)) {
            return $this->error_response('Dados de pessoas da família são obrigatórios', 400);
        }

        // Identify titular person
        $titular_data = null;
        foreach ($persons_data as $p) {
            if (FamilyPerson::is_titular($p['relation'] ?? '')) {
                $titular_data = $p;
                break;
            }
        }
        if (!$titular_data) {
            $titular_data = $persons_data[0];
            $titular_data['relation'] = FamilyPerson::RELATION_TITULAR;
        }

        // Validate Titular person mandatory fields
        if (empty($titular_data['name']) || empty($titular_data['cpf']) || empty($titular_data['phone'])) {
            return $this->error_response('Nome, CPF e Telefone são obrigatórios para a pessoa Titular', 400);
        }

        // Check if Titular person already exists by CPF
        $existing_person = Person::find_by_cpf($titular_data['cpf']);
        if ($existing_person) {
            return $this->error_response('Já existe uma pessoa cadastrada com este CPF', 500);
        }

        // Create Family record
        $family = new self();
        $family->set_year($family_data['year'] ?? date('Y'));
        $family->set_period($family_data['period'] ?? 1);
        $family->set_addr_cep($family_data['addr_cep'] ?? '');
        $family->set_addr_number($family_data['addr_number'] ?? '');
        $family->set_addr_compl($family_data['addr_compl'] ?? '');
        $family->set_notes($family_data['notes'] ?? '');

        if (!$family->save()) {
            return $this->error_response('Não foi possível salvar os dados da família', 500);
        }

        // Create Titular Person
        $person = new Person();
        $person->set_name($titular_data['name']);
        $person->set_cpf($titular_data['cpf']);
        $person->set_phone($titular_data['phone']);
        $person->set_birth_date($titular_data['birth_date'] ?? '');

        if (!$person->save()) {
            // rollback family if person fails
            DatabaseManager::delete(self::TABLE_NAME, ['id' => $family->id], ['%d']);
            return $this->error_response('Não foi possível salvar a pessoa titular', 500);
        }

        // Link via FamilyPerson
        $fp = new FamilyPerson();
        $fp->set_family_id($family->id);
        $fp->set_person_id($person->id);
        $fp->set_relation(FamilyPerson::RELATION_TITULAR);
        $fp->save();

        // Create and link all additional family members
        foreach ($persons_data as $member_data) {
            // Skip titular person (already created)
            if (FamilyPerson::is_titular($member_data['relation'] ?? '') || $member_data === $titular_data) {
                continue;
            }

            if (empty($member_data['name'])) {
                continue;
            }

            $member_person = null;
            if (!empty($member_data['cpf'])) {
                $member_person = Person::find_by_cpf($member_data['cpf']);
            }

            if (!$member_person) {
                $member_person = new Person();
                $member_person->set_name($member_data['name']);
                if (!empty($member_data['cpf'])) $member_person->set_cpf($member_data['cpf']);
                if (!empty($member_data['phone'])) $member_person->set_phone($member_data['phone']);
                if (!empty($member_data['birth_date'])) $member_person->set_birth_date($member_data['birth_date']);
                $member_person->save();
            }

            if ($member_person && isset($member_person->id) && $member_person->id > 0) {
                $fp_member = new FamilyPerson();
                $fp_member->set_family_id($family->id);
                $fp_member->set_person_id($member_person->id);
                $fp_member->set_relation($member_data['relation'] ?? FamilyPerson::RELATION_DEFAULT);
                $fp_member->save();
            }
        }

        // Return combined format compatible with frontend expectations
        $response_data = (array) $family;
        $response_data['name'] = $person->name;
        $response_data['cpf'] = $person->cpf;
        $response_data['phone'] = $person->phone;
        $response_data['birth_date'] = $person->birth_date;
        $response_data['person_id'] = $person->id;

        return $this->success_response($response_data);
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $raw_data = $request->get_json_params() ?? [];
        $data = $raw_data['updatedFamily'] ?? ($raw_data['family'] ?? $raw_data);
        $id = $request->get_param('id') ?? ($data['id'] ?? ($raw_data['id'] ?? null));

        if (!$id) {
            return $this->error_response('ID da família obrigatório', 400);
        }

        $family = self::get_by_id((int)$id);
        if (!$family) {
            return $this->error_response('Família não encontrada', 404);
        }

        // Update family table fields only (person fields are not modified here)
        if (isset($data['year'])) $family->set_year($data['year']);
        if (isset($data['period'])) $family->set_period($data['period']);
        if (isset($data['addr_cep'])) $family->set_addr_cep($data['addr_cep']);
        if (isset($data['addr_number'])) $family->set_addr_number($data['addr_number']);
        if (isset($data['addr_compl'])) $family->set_addr_compl($data['addr_compl']);
        if (isset($data['notes'])) $family->set_notes($data['notes']);

        $family->save();

        return $this->success_response('Família atualizada com sucesso');
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $id = $request->get_param('id') ?? $request->get_json_params()['id'] ?? null;

        if (!$id) {
            return $this->error_response('ID obrigatório', 400);
        }

        $id = (int)$id;

        // Cascade delete all members (deletes each Person and all their relations)
        $members = FamilyPerson::get_by_family($id);
        foreach ($members as $m) {
            $person_id = is_array($m) ? ($m['person_id'] ?? null) : ($m->person_id ?? null);
            if (!empty($person_id)) {
                Person::delete((int)$person_id);
            }
        }

        // Delete family record
        $result = DatabaseManager::delete(self::TABLE_NAME, ['id' => $id], ['%d']);

        if ($result !== false && $result > 0) {
            return $this->success_response('Família e vínculos deletados com sucesso');
        }

        return $this->error_response('Não foi possível deletar a família', 500);
    }
}
