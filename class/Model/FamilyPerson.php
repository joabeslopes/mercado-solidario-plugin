<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Base;
use Mercado_Solidario\Database\DatabaseManager;
use WP_REST_Request;
use WP_REST_Response;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class FamilyPerson extends Base\Model {

    public const TABLE_NAME = 'family_person';

    public int $family_id;
    public int $person_id;
    public string $relation = 'Principal';

    public const ALLOWED_RELATIONS = [
        'Principal',
        'Pai',
        'Mãe',
        'Irmã(o)',
        'Filha(o)',
        'Neta(o)',
        'Prima(o)',
        'Outros'
    ];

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
            'family_id bigint(20) unsigned NOT NULL',
            'person_id bigint(20) unsigned NOT NULL',
            'relation varchar(50) NOT NULL DEFAULT \'Principal\'',
            'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];

        $keys = [
            'PRIMARY KEY (family_id, person_id)',
            'KEY family_id (family_id)',
            'KEY person_id (person_id)'
        ];

        DatabaseManager::create_table(self::TABLE_NAME, $columns, $keys);
    }

    public function set_family_id($family_id): void {
        $this->family_id = (int) sanitize_text_field((string) $family_id);
    }

    public function set_person_id($person_id): void {
        $this->person_id = (int) sanitize_text_field((string) $person_id);
    }

    public function set_relation($relation): void {
        $sanit_rel = sanitize_text_field($relation ?? '');
        if (in_array($sanit_rel, self::ALLOWED_RELATIONS)) {
            $this->relation = $sanit_rel;
        } else {
            $this->relation = 'Outros';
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

    public static function build_from_db(object|array $row): FamilyPerson {
        $fp = new FamilyPerson();
        $fp->fill_from_array((array) $row);
        return $fp;
    }

    public static function get_member(int $family_id, int $person_id): ?FamilyPerson {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE family_id = %d AND person_id = %d",
            [$family_id, $person_id]
        );

        return $row ? self::build_from_db($row) : null;
    }

    public static function get_by_family(int $family_id): array {
        $table_name = self::get_table_name();
        $person_table = Person::get_table_name();

        $query = "
            SELECT fp.*, p.name, p.cpf, p.phone, p.birth_date
            FROM {$table_name} fp
            JOIN {$person_table} p ON fp.person_id = p.id
            WHERE fp.family_id = %d
            ORDER BY (fp.relation = 'Principal') DESC, fp.created_at ASC
        ";

        $rows = DatabaseManager::get_results($query, [$family_id]);
        return $rows ?: [];
    }

    public static function get_principal(int $family_id): ?array {
        $table_name = self::get_table_name();
        $person_table = Person::get_table_name();

        $query = "
            SELECT fp.*, p.name, p.cpf, p.phone, p.birth_date
            FROM {$table_name} fp
            JOIN {$person_table} p ON fp.person_id = p.id
            WHERE fp.family_id = %d AND fp.relation = 'Principal'
            LIMIT 1
        ";

        $row = DatabaseManager::get_row($query, [$family_id]);
        return $row ? (array)$row : null;
    }

    public function save(): bool {
        if (empty($this->family_id) || empty($this->person_id)) {
            return false;
        }

        // Validate single 'Principal' constraint
        if ($this->relation === 'Principal') {
            $existing_principal = self::get_principal($this->family_id);
            if ($existing_principal && (int)$existing_principal['person_id'] !== $this->person_id) {
                return false; // Cannot have multiple principals
            }
        }

        $existing = self::get_member($this->family_id, $this->person_id);

        if ($existing) {
            return DatabaseManager::update(
                self::TABLE_NAME,
                ['relation' => $this->relation],
                ['family_id' => $this->family_id, 'person_id' => $this->person_id],
                ['%s'],
                ['%d', '%d']
            ) !== false;
        } else {
            $data = [
                'family_id' => $this->family_id,
                'person_id' => $this->person_id,
                'relation'  => $this->relation,
            ];
            $format = ['%d', '%d', '%s'];

            return DatabaseManager::insert(
                self::TABLE_NAME,
                $data,
                $format
            ) !== false;
        }
    }

    public static function delete_member(int $family_id, int $person_id): bool {
        $table_name = self::get_table_name();
        $row = DatabaseManager::get_row(
            "SELECT * FROM {$table_name} WHERE family_id = %d AND person_id = %d",
            [$family_id, $person_id]
        );

        if (!$row) {
            return false;
        }

        // Principal cannot be deleted
        $relation = is_array($row) ? ($row['relation'] ?? '') : ($row->relation ?? '');
        if ($relation === 'Principal') {
            return false;
        }

        // Deletion of a family member deletes the Person and all their relations
        return Person::delete($person_id);
    }

    // REST handlers
    public function get(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        if (!$family_id) {
            return $this->error_response('ID da família obrigatório', 400);
        }

        $members = self::get_by_family((int)$family_id);
        return $this->success_response($members);
    }

    public function post(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params();
        $family_id = $request->get_param('family_id') ?? ($data['family_id'] ?? null);

        if (!$family_id || empty($data['name'])) {
            return $this->error_response('Dados inválidos para adição de membro', 400);
        }

        $person = new Person();
        $person->set_name($data['name']);
        if (!empty($data['cpf'])) $person->set_cpf($data['cpf']);
        if (!empty($data['phone'])) $person->set_phone($data['phone']);
        if (!empty($data['birth_date'])) $person->set_birth_date($data['birth_date']);

        if (!$person->save()) {
            return $this->error_response('Erro ao salvar pessoa', 500);
        }

        $fp = new self();
        $fp->set_family_id((int)$family_id);
        $fp->set_person_id($person->id);
        $fp->set_relation($data['relation'] ?? 'Outros');

        if ($fp->save()) {
            return $this->success_response([
                'family_id' => $fp->family_id,
                'person_id' => $fp->person_id,
                'relation' => $fp->relation,
                'name' => $person->name,
                'cpf' => $person->cpf,
                'phone' => $person->phone,
                'birth_date' => $person->birth_date
            ]);
        }

        return $this->error_response('Erro ao vincular membro à família', 500);
    }

    public function update_single_member(int $family_id, int $person_id, array $data): array|string {
        $existing = self::get_member($family_id, $person_id);
        if (!$existing) {
            return 'Membro não encontrado nesta família';
        }

        $person = Person::get_by_id($person_id);
        if (!$person) {
            return 'Pessoa não encontrada';
        }

        if (!empty($data['cpf'])) {
            $existing_cpf_person = Person::find_by_cpf($data['cpf']);
            if ($existing_cpf_person && (int)$existing_cpf_person->id !== $person_id) {
                return 'CPF já cadastrado para outra pessoa';
            }
        }

        if (isset($data['name'])) {
            $person->set_name($data['name']);
        }
        if (array_key_exists('cpf', $data)) {
            $person->set_cpf($data['cpf']);
        }
        if (array_key_exists('phone', $data)) {
            $person->set_phone($data['phone']);
        }
        if (isset($data['birth_date'])) {
            $bdate = $data['birth_date'];
            if (strpos($bdate, '/') !== false) {
                $parts = explode('/', $bdate);
                if (count($parts) === 3) {
                    $bdate = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
                }
            }
            $person->set_birth_date($bdate);
        }

        if (!$person->save()) {
            return 'Erro ao atualizar dados pessoais';
        }

        // Update relation in ms_family_person if non-Principal
        $relation = $existing->relation;
        if (isset($data['relation'])) {
            if ($existing->relation === 'Principal' && $data['relation'] !== 'Principal') {
                return 'A relação do membro Principal não pode ser alterada';
            }
            if ($existing->relation !== 'Principal' && $data['relation'] === 'Principal') {
                return 'Não é permitido alterar outro membro para Principal';
            }
            if ($existing->relation !== $data['relation']) {
                DatabaseManager::update(
                    self::TABLE_NAME,
                    ['relation' => $data['relation']],
                    ['family_id' => $family_id, 'person_id' => $person_id],
                    ['%s'],
                    ['%d', '%d']
                );
                $relation = $data['relation'];
            }
        }

        return [
            'family_id'  => $family_id,
            'person_id'  => $person_id,
            'relation'   => $relation,
            'name'       => $person->name,
            'cpf'        => $person->cpf,
            'phone'      => $person->phone,
            'birth_date' => $person->birth_date
        ];
    }

    public function put(WP_REST_Request $request): WP_REST_Response {
        $data = $request->get_json_params() ?? [];
        $family_id = $request->get_param('family_id') ?? ($data['family_id'] ?? null);

        if (!$family_id) {
            return $this->error_response('family_id é obrigatório', 400);
        }
        $family_id = (int)$family_id;

        // Batch update with 'members'
        if (isset($data['members']) && is_array($data['members'])) {
            $updated = [];
            foreach ($data['members'] as $m) {
                $p_id = $m['person_id'] ?? ($m['id'] ?? null);
                if ($p_id) {
                    $res = $this->update_single_member($family_id, (int)$p_id, $m);
                    if (is_array($res)) {
                        $updated[] = $res;
                    } else {
                        return $this->error_response($res, 400);
                    }
                }
            }
            return $this->success_response($updated);
        }

        // Single member update
        $person_id = $request->get_param('person_id') ?? ($data['person_id'] ?? ($data['id'] ?? null));
        if (!$person_id) {
            return $this->error_response('Parâmetros inválidos: person_id é obrigatório', 400);
        }

        $res = $this->update_single_member($family_id, (int)$person_id, $data);
        if (!is_array($res)) {
            return $this->error_response($res, 400);
        }

        return $this->success_response($res);
    }

    public function delete(WP_REST_Request $request): WP_REST_Response {
        $family_id = $request->get_param('family_id');
        $person_id = $request->get_param('person_id');

        if (!$family_id || !$person_id) {
            return $this->error_response('Parâmetros inválidos', 400);
        }

        if (self::delete_member((int)$family_id, (int)$person_id)) {
            return $this->success_response('Membro removido com sucesso');
        }

        return $this->error_response('Não foi possível remover o membro (o Principal não pode ser excluído)', 400);
    }
}
