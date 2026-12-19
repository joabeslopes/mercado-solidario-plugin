<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class EntityPersonLog extends Base\Controller {

    public function __construct() {
        $this->model = new Model\EntityPersonLog();
        $this->read_capability = CapabilitiesManager::$family_read;

        $collection_route = '/entity/(?P<entity_id>\d+)/log';
        $item_route       = '/entity/(?P<entity_id>\d+)/log/(?P<id>\d+)';

        $this->register(['get', 'post'], $collection_route);
        $this->register(['get', 'put', 'delete'], $item_route);
    }
}
