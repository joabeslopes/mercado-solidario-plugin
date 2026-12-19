<?php

namespace Mercado_Solidario\Controller;
use Mercado_Solidario\Model;
use Mercado_Solidario\Pages;
use Mercado_Solidario\Base;
use Mercado_Solidario\Security\CapabilitiesManager;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class Checkin extends Base\Controller{

    public static string $post_type = MERCADO_SOLIDARIO_POST_PREFIX.'checkin';

    public function __construct(){

        $this->model = new Model\Checkin();
        add_action('init', [$this, 'load_post_type']);
        $this->register('post');
    }

    public function load_post_type() {
        register_post_type(self::$post_type, [
            'public' => false,
            'show_ui' => true,
            'supports' => ['title'],
            'show_in_menu' => Pages\Main_Page::$menu_slug,
            'capabilities' => CapabilitiesManager::post_type_capabilities(
                CapabilitiesManager::$checkin,
                ['create_posts' => 'do_not_allow']
            ),
            'map_meta_cap' => true,
            'labels' => [
                'name' => 'Histórico de entradas'
            ]
        ]);

        new Pages\Checkin_Post_Detail(self::$post_type);
    }

};