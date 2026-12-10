<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class FamilyPerson extends Base\Controller {

    public function __construct() {
        $this->model = new Model\FamilyPerson();

        $collection_route = '/family/(?P<family_id>\d+)/person';
        $item_route       = '/family/(?P<family_id>\d+)/person/(?P<person_id>\d+)';

        $this->register(['get', 'post', 'put'], $collection_route);
        $this->register(['put', 'delete'], $item_route);
    }
}
