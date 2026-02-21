<?php

namespace Mercado_Solidario\Model;
use Mercado_Solidario\Controller;
use WP_Post;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family {

    public int $id;
    public int $year;
    public int $period;
    public string $name;
    public string $cpf;
    public string $phone;
    public float $monthly_balance;
    public string $notes = '';
    public string $addr_cep;
    public int $addr_number;
    public string $addr_compl = '';

    public function set_id($id): void {
        $this->id = (int) sanitize_text_field($id);
    }

    public function set_year($year): void {
        $this->year = (int) sanitize_text_field($year);
    }

    public function set_period($period): void {
        $this->period = (int) sanitize_text_field($period);
    }

    public function set_name($name): void {
        $this->name = sanitize_text_field($name);
    }

    public function set_cpf($cpf): void {
        $this->cpf = sanitize_text_field($cpf);
    }

    public function set_phone($phone): void {
        $this->phone = sanitize_text_field($phone);
    }

    public function set_monthly_balance($balance): void {
        $this->monthly_balance = (float) sanitize_text_field($balance);
    }

    public function set_notes($notes): void {
        $this->notes = sanitize_text_field($notes);
    }

    public function set_addr_cep($cep): void {
        $this->addr_cep = sanitize_text_field($cep);
    }

    public function set_addr_number($addr_number): void {
        $this->addr_number = (int) sanitize_text_field($addr_number);
    }

    public function set_addr_compl($addr_compl): void {
        $this->addr_compl = sanitize_text_field($addr_compl);
    }

    public static function build_from_post(WP_Post $post): Family {
        $family = new Family();
        $id = $post->ID;

        $family->set_id($id);
        $family->set_year(get_post_meta($id, 'year', true));
        $family->set_period(get_post_meta($id, 'period', true));
        $family->set_name($post->post_title);
        $family->set_cpf(get_post_meta($id, 'cpf', true));
        $family->set_phone(get_post_meta($id, 'phone', true));
        $family->set_monthly_balance(get_post_meta($id, 'monthly_balance', true));
        $family->set_notes(get_post_meta($id, 'notes', true));
        $family->set_addr_cep(get_post_meta($id, 'addr_cep', true));
        $family->set_addr_number(get_post_meta($id, 'addr_number', true));
        $family->set_addr_compl(get_post_meta($id, 'addr_compl', true));

        return $family;
    }

    public function save(): bool {
        if ( empty($this->year) || empty($this->period) ||  $this->name == '' || $this->cpf == '' || $this->phone == '' || $this->addr_cep == '' || empty($this->addr_number) ){
            return false;
        };

        if (!isset($this->id)) {
            $post_id = wp_insert_post([
                'post_type'   => Controller\Families::$post_type,
                'post_title'  => $this->name,
                'post_status' => 'publish',
            ]);
    
            if (is_wp_error($post_id)) {
                return false;
            } else {
                $this->set_id($post_id);
            };
        };

        update_post_meta($this->id, 'year', $this->year);
        update_post_meta($this->id, 'period', $this->period);
        update_post_meta($this->id, 'cpf', $this->cpf);
        update_post_meta($this->id, 'phone', $this->phone);
        update_post_meta($this->id, 'monthly_balance', $this->monthly_balance);
        update_post_meta($this->id, 'notes', $this->notes);
        update_post_meta($this->id, 'addr_cep', $this->addr_cep);
        update_post_meta($this->id, 'addr_number', $this->addr_number);
        update_post_meta($this->id, 'addr_compl', $this->addr_compl);

        return true;
    }

    public function fill_from_array(array $data): void {
        foreach ($data as $key => $value) {
            $method_name = 'set_' . $key;

            if (method_exists($this, $method_name)) {
                $this->$method_name($value);
            };
        };
    }

};