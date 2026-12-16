<?php

namespace Mercado_Solidario\Security;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class CapabilitiesManager {
    // Roles
    public string $role_checkin = 'ms_checkin';
    public string $role_checkout = 'ms_checkout';
    public string $role_family = 'ms_family';
    public string $role_admin = 'ms_admin';

    // Capabilities
    public static string $checkin = 'ms_checkin';
    public static string $checkout = 'ms_checkout';
    public static string $family = 'ms_family';
    public static string $default = 'ms_default';
    public static string $stock = 'ms_stock';
    public static string $supplier = 'ms_supplier';
    public static string $reports = 'ms_reports';
    public static string $entity = 'ms_entity';
    public static string $entityperson = 'ms_entity_person';
    public static string $entitypersonlog = 'ms_entity_person_log';
    public static string $familyperson = 'ms_family_person';

    public array $caps = [];

    public function __construct(){

        $this->caps = [
            'wordpress' => [
                'read' => true,
                'read_post' => true,
                'edit_post' => true,
                'edit_published_posts' => true,
                'edit_others_posts' => true,
                'publish_posts' => true,
                'edit_posts' => true
            ],
            'checkin' => [
                self::$default,
                self::$checkin,
                self::$stock,
                self::$supplier
            ],
            'checkout' => [
                self::$default,
                self::$checkout,
                self::$stock
            ],
            'family' => [
                self::$default,
                self::$family,
                self::$entity,
                self::$entityperson,
                self::$entitypersonlog,
                self::$familyperson
            ],
            'admin' => [
                self::$default,
                self::$checkin,
                self::$checkout,
                self::$family,
                self::$stock,
                self::$supplier,
                self::$reports,
                self::$entity,
                self::$entityperson,
                self::$entitypersonlog,
                self::$familyperson
            ]
        ];

        register_activation_hook(
            MERCADO_SOLIDARIO_DIR.'mercado-solidario.php',
            [$this, 'addCustomRoles']
        );

        register_deactivation_hook(
            MERCADO_SOLIDARIO_DIR.'mercado-solidario.php',
            [$this, 'removeCustomRoles']
        );

    }

    public function addCustomRoles(): void
    {

        $editor = get_role('editor');
        $shop_manager = get_role('shop_manager');
        $administrator = get_role('administrator');

        add_role(
            $this->role_checkin,
            'Mercado Solidario Entradas',
            array_fill_keys(
                $this->caps['checkin'],
                true
            ) + $this->caps['wordpress']
        );

        add_role(
            $this->role_checkout,
            'Mercado Solidario Saidas',
            array_fill_keys(
                $this->caps['checkout'],
                true
            ) + $this->caps['wordpress']
        );

        add_role(
            $this->role_family,
            'Mercado Solidario Famílias',
            array_fill_keys(
                $this->caps['family'],
                true
            ) + $this->caps['wordpress']
        );

        add_role(
            $this->role_admin,
            'Mercado Solidario Admin',
            array_fill_keys(
                $this->caps['admin'],
                true
            ) + $editor->capabilities
              + $shop_manager->capabilities
        );


        foreach ($this->caps['admin'] as $cap){
            $administrator->add_cap($cap);
        };

    }

    public function removeCustomRoles(): void
    {

        remove_role( $this->role_checkin );
        remove_role( $this->role_checkout );
        remove_role( $this->role_family );
        remove_role( $this->role_admin );

        $wp_adm_role = get_role('administrator');

        foreach ($this->caps['admin'] as $cap){
            $wp_adm_role->remove_cap($cap);
        };

    }

    public static function getFromClass(object|string $class): string
    {
        $ref = new \ReflectionClass($class);

        if (!$ref){
            return '';
        };

        $className = $ref->getShortName();

        $property = strtolower($className);

        $capClass = new \ReflectionClass(self::class);

        if (!$capClass->hasProperty($property)) {
            return $property;
        };

        $prop = $capClass->getProperty($property);

        if (!$prop->isPublic()) {
            return '';
        };

        return $prop->getValue();
    }

}
