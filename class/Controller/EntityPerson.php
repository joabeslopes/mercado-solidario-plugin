<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityPerson extends Base\Controller {
    public static string $post_type = MERCADO_SOLIDARIO_POST_PREFIX.'entity_person';

    public function __construct() {
        $this->model = new Model\EntityPerson();

        $collection_route = '/persons/(?P<person_id>\d+)/entities';
        $item_route       = '/persons/(?P<person_id>\d+)/entities/(?P<entity_id>\d+)';

        $this->register(['get', 'post'], $collection_route);
        $this->register(['put', 'delete'], $item_route);
    }

    public function register_post_type() {
        // Legacy post type loader retained for backward compatibility
    }

}
