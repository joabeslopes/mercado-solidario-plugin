<?php

namespace Mercado_Solidario\Base;
use Mercado_Solidario\Security\CapabilitiesManager;
use ReflectionClass;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Controller {

    public static string $post_type;
    public object $model;

    // Optional capability that grants only GET requests on this controller
    public ?string $read_capability = null;

    public function get_permission(\WP_REST_Request $request){
        if (
            $this->read_capability !== null
            && $request->get_method() === 'GET'
            && current_user_can( $this->read_capability )
        ) {
            return true;
        };

        return current_user_can( CapabilitiesManager::getFromClass($this) );
    }

    public function register(string|array $method, ?string $route = null, ?callable $callback = null, ?callable $permission_callback = null, array $args = []){
        if (is_array($method)) {
            foreach ($method as $m) {
                $this->register($m, $route, $callback, $permission_callback, $args);
            }
            return;
        }

        if ($route !== null || $callback !== null || $permission_callback !== null || !empty($args)) {
            add_action( 'rest_api_init', function() use ($method, $route, $callback, $permission_callback, $args) {
                $this->set_route($method, $route, $callback, $permission_callback, $args);
            });
        } else {
            add_action( 'rest_api_init', [ $this, $method ] );
        }
    }

    public function register_routes(){
        $this->register('get');
        $this->register('post');
        $this->register('put');
        $this->register('delete');
    }

    public function set_route(string|array $method, ?string $route = null, ?callable $callback = null, ?callable $permission_callback = null, array $args = []){
        if (is_array($method)) {
            foreach ($method as $m) {
                $this->set_route($m, $route, $callback, $permission_callback, $args);
            }
            return;
        }

        $route_args = [
            'methods' => strtoupper($method),
            'callback' => $callback ?? [ $this->model, $method ],
            'permission_callback' => $permission_callback ?? [ $this, 'get_permission' ],
        ];

        if (!empty($args)) {
            $route_args['args'] = $args;
        }

        register_rest_route(
            MERCADO_SOLIDARIO_REST_NAMESPACE,
            $route ?? self::get_base_route($this),
            $route_args
        );
    }

    public static function get_base_route($class):string{
        $ref = new ReflectionClass($class);

        if (!$ref){
            return '';
        };

        $className = $ref->getShortName();

        return strtolower($className);
    }

    public function get() {
        $this->set_route('get');
    }

    public function post() {
        $this->set_route('post');
    }

    public function delete() {
        $this->set_route('delete');
    }

    public function put() {
        $this->set_route('put');
    }

}
