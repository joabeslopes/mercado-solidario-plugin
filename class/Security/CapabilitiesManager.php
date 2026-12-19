<?php

namespace Mercado_Solidario\Security;

// don't call the file directly
defined( 'ABSPATH' ) || die;

class CapabilitiesManager {
    // Roles
    public string $role_checkin = 'ms_checkin';
    public string $role_checkout = 'ms_checkout';
    public string $role_family = 'ms_family';
    public string $role_family_read = 'ms_family_read';
    public string $role_admin = 'ms_admin';

    // Capabilities
    public static string $checkin = 'ms_checkin';
    public static string $checkout = 'ms_checkout';
    public static string $family = 'ms_family';
    public static string $family_read = 'ms_family_read';
    public static string $default = 'ms_default';
    public static string $stock = 'ms_stock';
    public static string $supplier = 'ms_supplier';
    public static string $reports = 'ms_reports';
    public static string $entity = 'ms_entity';
    public static string $entityperson = 'ms_entity_person';
    public static string $entitypersonlog = 'ms_entity_person_log';
    public static string $familyperson = 'ms_family_person';

    // Slugs from older versions, removed on activation and deactivation
    public array $legacy_roles = ['ms_families'];
    public array $legacy_caps = ['ms_families'];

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
                self::$family_read,
                self::$entity,
                self::$entityperson,
                self::$entitypersonlog,
                self::$familyperson
            ],
            'family_read' => [
                self::$default,
                self::$family_read
            ],
            'admin' => [
                self::$default,
                self::$checkin,
                self::$checkout,
                self::$family,
                self::$family_read,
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
        $this->removeLegacyRoles();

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
            'Mercado Solidario Famílias Gerência',
            array_fill_keys(
                $this->caps['family'],
                true
            ) + $this->caps['wordpress']
        );

        // Read-only role: only edit_posts from the WordPress capabilities,
        // so WooCommerce lets it into wp-admin and shows the admin bar.
        add_role(
            $this->role_family_read,
            'Mercado Solidario Famílias Leitura',
            array_fill_keys(
                $this->caps['family_read'],
                true
            ) + [
                'read' => true,
                'edit_posts' => true
            ]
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
        $this->removeLegacyRoles();

        remove_role( $this->role_checkin );
        remove_role( $this->role_checkout );
        remove_role( $this->role_family );
        remove_role( $this->role_family_read );
        remove_role( $this->role_admin );

        $wp_adm_role = get_role('administrator');

        foreach ($this->caps['admin'] as $cap){
            $wp_adm_role->remove_cap($cap);
        };

    }

    private function removeLegacyRoles(): void
    {
        foreach ($this->legacy_roles as $role){
            remove_role( $role );
        };

        $wp_adm_role = get_role('administrator');

        foreach ($this->legacy_caps as $cap){
            $wp_adm_role->remove_cap($cap);
        };
    }

    /**
     * Maps every primitive capability of a post type to one plugin capability,
     * so only roles holding it can see and manage the post type in wp-admin.
     */
    public static function post_type_capabilities(string $capability, array $overrides = []): array
    {
        return $overrides + [
            'edit_posts'             => $capability,
            'edit_others_posts'      => $capability,
            'edit_published_posts'   => $capability,
            'edit_private_posts'     => $capability,
            'publish_posts'          => $capability,
            'read_private_posts'     => $capability,
            'delete_posts'           => $capability,
            'delete_others_posts'    => $capability,
            'delete_published_posts' => $capability,
            'delete_private_posts'   => $capability,
            'create_posts'           => $capability,
            'read'                   => 'read',
        ];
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
