<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family extends Base\Controller {

    public function __construct() {
        $this->model = new Model\Family();
        $this->read_capability = CapabilitiesManager::$family_read;

        $item_route = '/family/(?P<id>\d+)';

        $this->register('get');
        $this->register('post');
        $this->register(['put', 'delete'], $item_route);
    }
}
