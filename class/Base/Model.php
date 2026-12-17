<?php

namespace Mercado_Solidario\Base;
use WP_REST_Request;
use WP_REST_Response;
use WP_Post;
use ReflectionClass;
use ReflectionProperty;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Model {

    public function success_response( $data=true, $status=200 ): WP_REST_Response {
        return new WP_REST_Response(
            [ 'data' => $data ],
            $status
        );
    }

    public function error_response( $data='', $status=500 ): WP_REST_Response {
        return new WP_REST_Response(
            [ 'data' => $data ],
            $status
        );
    }
    /**
     * Read an id from the route URL only. WP_REST_Request::get_param() gives the
     * JSON body priority over the URL, so a body value could override the route.
     */
    public static function get_route_param(WP_REST_Request $request, string $key) {
        return $request->get_url_params()[$key] ?? null;
    }

    /**
     * Normalize a stored key value: sanitized, lowercase and without accents.
     * Readable labels are a frontend responsibility.
     */
    public static function normalize_key($value): string {
        $sanit = sanitize_text_field((string) ($value ?? ''));
        return strtolower(remove_accents($sanit));
    }

    public static function build_from_post(WP_Post $post){
    }
    public function get(WP_REST_Request $request): WP_REST_Response {
    }
    public function post(WP_REST_Request $request): WP_REST_Response {
    }
    public function delete(WP_REST_Request $request): WP_REST_Response  {
    }
    public function put(WP_REST_Request $request): WP_REST_Response  {
    }

    public function get_attributes(): array {
        $attributes = [];
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);
        foreach ($properties as $property) {
            $attributes[] = $property->getName();
        };
        return $attributes;
    }
};