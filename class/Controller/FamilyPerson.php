<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class FamilyPerson extends Base\Controller {

    public function __construct() {
        $this->model = new Model\FamilyPerson();
        $this->read_capability = CapabilitiesManager::$family_read;

        $collection_route = '/family/(?P<family_id>\d+)/person';
        $item_route       = '/family/(?P<family_id>\d+)/person/(?P<person_id>\d+)';

        $this->register(['get', 'post'], $collection_route);
        $this->register(['put', 'delete'], $item_route);
    }
}
