<?php

namespace Mercado_Solidario\Pages;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Family extends Subpage {

    public string $page_title = 'Famílias';
    public string $menu_title = 'Famílias';
    public string $menu_slug = 'mercado-solidario-family';

    public function __construct() {
        // Both family roles open the page; write access is checked by the REST API
        $this->capability = CapabilitiesManager::$family_read;
        parent::__construct();
    }

}