<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Base;
use Mercado_Solidario\Model;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family extends Base\Controller {

    public function __construct() {
        $this->model = new Model\Family();
        $this->register('get');
        $this->register('post');
        $this->register('put');
        $this->register('delete');
    }
}
