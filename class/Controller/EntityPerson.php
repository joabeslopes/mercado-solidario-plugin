<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityPerson extends Base\Controller {
    public static string $post_type = MERCADO_SOLIDARIO_POST_PREFIX.'entity_person';

    public function __construct() {
        $this->model = new Model\EntityPerson();
        $this->read_capability = CapabilitiesManager::$family_read;

        $collection_route   = '/entity/(?P<entity_id>\d+)/person';
        $item_route         = '/entity/(?P<entity_id>\d+)/person/(?P<person_id>\d+)';
        $person_route       = '/entity/person/(?P<person_id>\d+)';

        $this->register(['get', 'post'], $collection_route);
        $this->register(['get', 'put', 'delete'], $item_route);
        $this->register(['get'], $person_route);
    }
}
