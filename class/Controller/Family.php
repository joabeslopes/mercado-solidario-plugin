<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family extends Base\Controller {

    public function __construct() {
        $this->model = new Model\Family();
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() {
        register_rest_route(
            MERCADO_SOLIDARIO_REST_NAMESPACE,
            '/families',
            [
                'methods' => 'GET',
                'callback' => [ $this->model, 'get' ],
                'permission_callback' => [$this, 'get_permission']
            ]
        );

        register_rest_route(
            MERCADO_SOLIDARIO_REST_NAMESPACE,
            '/families',
            [
                'methods' => 'POST',
                'callback' => [ $this->model, 'post' ],
                'permission_callback' => [$this, 'get_permission']
            ]
        );

        register_rest_route(
            MERCADO_SOLIDARIO_REST_NAMESPACE,
            '/families',
            [
                'methods' => 'PUT',
                'callback' => [ $this->model, 'put' ],
                'permission_callback' => [$this, 'get_permission']
            ]
        );

        register_rest_route(
            MERCADO_SOLIDARIO_REST_NAMESPACE,
            '/families',
            [
                'methods' => 'DELETE',
                'callback' => [ $this->model, 'delete' ],
                'permission_callback' => [$this, 'get_permission']
            ]
        );
    }
}
