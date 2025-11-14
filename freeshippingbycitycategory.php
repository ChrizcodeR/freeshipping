<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class FreeShippingByCityCategory extends Module
{
    protected $config_form = false;

    public function __construct()
    {
        $this->name = 'freeshippingbycitycategory';
        $this->tab = 'shipping_logistics';
        $this->version = '2.1.0';
        $this->author = 'Chriz Rodriguez';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Free Shipping by City, Category & Product');
        $this->description = $this->l('Configure free shipping rules based on cities, categories, and specific products with an intuitive interface.');

        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => _PS_VERSION_);
    }

    public function install()
    {
        // Check if required files exist
        if (!file_exists(dirname(__FILE__) . '/sql/install.sql')) {
            $this->_errors[] = $this->l('Install SQL file is missing');
            return false;
        }

        if (!file_exists(dirname(__FILE__) . '/classes/FreeShippingRule.php')) {
            $this->_errors[] = $this->l('FreeShippingRule class file is missing');
            return false;
        }

        // Load the FreeShippingRule class
        require_once dirname(__FILE__) . '/classes/FreeShippingRule.php';

        // Install parent and database
        $installResult = parent::install() &&
            $this->installDb() &&
            $this->ensureSchema() &&
            $this->registerHook('actionCarrierProcess') &&
            $this->registerHook('actionCartSave') &&
            $this->registerHook('displayBackOfficeHeader') &&
            Configuration::updateValue('FREESHIP_CARRIER_ID', 0);

        if (!$installResult) {
            $this->_errors[] = $this->l('Installation failed. Please check server logs.');
        }

        return $installResult;
    }

    public function uninstall()
    {
        return parent::uninstall() &&
            $this->uninstallDb() &&
            Configuration::deleteByName('FREESHIP_CARRIER_ID');
    }

    protected function installDb()
    {
        try {
            $sqlFile = dirname(__FILE__) . '/sql/install.sql';
            if (!file_exists($sqlFile)) {
                $this->_errors[] = $this->l('SQL install file not found');
                return false;
            }

            $sql = str_replace('PREFIX_', _DB_PREFIX_, file_get_contents($sqlFile));
            $sql = str_replace('ENGINE_TYPE', _MYSQL_ENGINE_, $sql);
            
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    if (!Db::getInstance()->execute($statement)) {
                        $this->_errors[] = $this->l('Database error: ') . Db::getInstance()->getMsgError();
                        return false;
                    }
                }
            }
            return true;
        } catch (Exception $e) {
            $this->_errors[] = $this->l('Database installation error: ') . $e->getMessage();
            return false;
        }
    }

    protected function ensureSchema()
    {
        try {
            $col = Db::getInstance()->getValue('SHOW COLUMNS FROM `' . _DB_PREFIX_ . 'freeshipping_rule_cities` LIKE "id_city"');
            if (!$col) {
                $sql = 'ALTER TABLE `' . _DB_PREFIX_ . 'freeshipping_rule_cities` ADD `id_city` INT(11) UNSIGNED NULL AFTER `id_rule`';
                Db::getInstance()->execute($sql);
            }
            $col2 = Db::getInstance()->getValue('SHOW COLUMNS FROM `' . _DB_PREFIX_ . 'freeshipping_rules` LIKE "date_start"');
            if (!$col2) {
                Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . 'freeshipping_rules` ADD `date_start` DATETIME NULL AFTER `active`');
            }
            $col3 = Db::getInstance()->getValue('SHOW COLUMNS FROM `' . _DB_PREFIX_ . 'freeshipping_rules` LIKE "date_end"');
            if (!$col3) {
                Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . 'freeshipping_rules` ADD `date_end` DATETIME NULL AFTER `date_start`');
            }
            $exists = Db::getInstance()->getValue('SHOW TABLES LIKE "' . _DB_PREFIX_ . 'freeshipping_rule_manufacturers"');
            if (!$exists) {
                Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'freeshipping_rule_manufacturers` (`id_rule` INT(11) UNSIGNED NOT NULL, `id_manufacturer` INT(11) UNSIGNED NOT NULL, PRIMARY KEY (`id_rule`, `id_manufacturer`), KEY `idx_id_manufacturer` (`id_manufacturer`)) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
            }
            return true;
        } catch (Exception $e) {
            PrestaShopLogger::addLog('FreeShipping: ensureSchema error - ' . $e->getMessage(), 3);
            return false;
        }
    }

    protected function uninstallDb()
    {
        $sql = str_replace('PREFIX_', _DB_PREFIX_, file_get_contents(dirname(__FILE__) . '/sql/uninstall.sql'));
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                Db::getInstance()->execute($statement);
            }
        }
        return true;
    }

    public function getContent()
    {
        // Handle rule deletion
        if (Tools::getValue('delete_rule') && Tools::getValue('id_rule')) {
            $this->deleteRule((int)Tools::getValue('id_rule'));
        }

        // Handle AJAX requests
        if (Tools::getValue('ajax')) {
            $this->handleAjaxRequest();
            return;
        }

        $this->context->smarty->assign(array(
            'module_dir' => $this->_path,
            'ajax_url' => $this->context->link->getAdminLink('AdminModules').'&configure='.$this->name.'&ajax=1',
        ));

        return $this->renderRulesList() . $this->renderForm() . $this->renderAjaxInterface();
    }

    protected function renderRulesList()
    {
        $rules = $this->getAllRules();
        
        $this->context->smarty->assign(array(
            'rules' => $rules,
            'delete_url' => $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->name . '&delete_rule=1',
        ));

        return $this->context->smarty->fetch($this->local_path . 'views/templates/admin/rules_list.tpl');
    }

    protected function renderForm()
    {
        $this->context->smarty->assign(array(
            'module_dir' => $this->_path,
        ));
        return $this->context->smarty->fetch($this->local_path . 'views/templates/admin/configure.tpl');
    }

    protected function getConfigForm()
    {
        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Create New Free Shipping Rule'),
                    'icon' => 'icon-cogs',
                ),
                'input' => array(
                    array(
                        'type' => 'text',
                        'label' => $this->l('Rule Name'),
                        'name' => 'name',
                        'required' => true,
                        'lang' => false,
                        'desc' => $this->l('Enter a descriptive name for this rule'),
                    ),
                    array(
                        'type' => 'textarea',
                        'label' => $this->l('Description'),
                        'name' => 'description',
                        'lang' => false,
                        'desc' => $this->l('Optional description for this rule'),
                    ),
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Active'),
                        'name' => 'active',
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Enabled')
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('Disabled')
                            )
                        ),
                    ),
                    array(
                        'type' => 'free',
                        'label' => $this->l('Products'),
                        'name' => 'products_selector',
                        'desc' => $this->l('Select specific products for free shipping'),
                    ),
                    array(
                        'type' => 'free',
                        'label' => $this->l('Categories'),
                        'name' => 'categories_selector',
                        'desc' => $this->l('Select categories for free shipping'),
                    ),
                    array(
                        'type' => 'free',
                        'label' => $this->l('Cities'),
                        'name' => 'cities_selector',
                        'desc' => $this->l('Select cities for free shipping'),
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Save Rule'),
                    'class' => 'btn btn-default pull-right',
                ),
            ),
        );
    }

    protected function getConfigFormValues()
    {
        return array(
            'name' => '',
            'description' => '',
            'active' => true,
        );
    }

    protected function renderAjaxInterface()
    {
        $ajaxUrl = $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->name . '&ajax=1';
        return '<div id="freeshipping-ajax-container" data-ajax-url="' . $ajaxUrl . '"></div>';
    }

    public function hookDisplayBackOfficeHeader()
    {
        if (Tools::getValue('configure') == $this->name) {
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
            $this->context->controller->addJS($this->_path . 'views/js/admin.js');
            $this->context->controller->addJqueryUI('ui.autocomplete');
        }
    }

    public function hookActionCarrierProcess($params)
    {
        if (!isset($params['cart']) || !($params['cart'] instanceof Cart)) {
            return;
        }

        $cart = $params['cart'];
        $address = new Address($cart->id_address_delivery);
        $city = Tools::strtolower(trim($address->city));

        $applicableRules = $this->getApplicableRules($cart, $city);
        
        if (!empty($applicableRules)) {
            $carrierId = $this->getFreeCarrier();
            if ($carrierId) {
                $cart->id_carrier = (int)$carrierId;
                $cart->update();
            }
            $this->applyFreeShippingCartRule($cart);
        } else {
            $this->removeFreeShippingCartRule($cart);
        }
    }

    protected function getApplicableRules($cart, $city)
    {
        $rules = $this->getActiveRules();
        $applicableRules = array();
        
        foreach ($rules as $rule) {
            if ($this->isRuleApplicable($rule, $cart, $city)) {
                $applicableRules[] = $rule;
            }
        }
        
        return $applicableRules;
    }

    protected function isRuleApplicable($rule, $cart, $city)
    {
        $cityMatch = false;
        $productMatch = false;
        $categoryMatch = false;
        $manufacturerMatch = false;
        
        // Check city (by name and optionally by id_city if address has it)
        $ruleCities = $this->getRuleCities($rule['id_rule']);
        $ruleCityIds = $this->getRuleCityIds($rule['id_rule']);
        
        $addressCityInfo = $this->getAddressCityInfo(new Address($cart->id_address_delivery));
        $addrCityName = Tools::strtolower(trim($addressCityInfo['name']));
        $addrCityId = $addressCityInfo['id_city'];
        
        if (empty($ruleCities) && empty($ruleCityIds)) {
            $cityMatch = true;
        } else {
            if (!empty($ruleCities) && in_array($addrCityName, array_map('strtolower', $ruleCities))) {
                $cityMatch = true;
            }
            if ($addrCityId && !empty($ruleCityIds) && in_array((int)$addrCityId, array_map('intval', $ruleCityIds))) {
                $cityMatch = true;
            }
        }
        
        $ruleProducts = $this->getRuleProducts($rule['id_rule']);
        $ruleCategories = $this->getRuleCategories($rule['id_rule']);
        $ruleManufacturers = $this->getRuleManufacturers($rule['id_rule']);
        
        if (empty($ruleProducts) && empty($ruleCategories) && empty($ruleManufacturers)) {
            $productMatch = true;
            $categoryMatch = true;
            $manufacturerMatch = true;
        } else {
            foreach ($cart->getProducts() as $product) {
                if (!empty($ruleProducts) && in_array($product['id_product'], $ruleProducts)) {
                    $productMatch = true;
                }
                
                if (!empty($ruleCategories)) {
                    $productCategories = Product::getProductCategories((int)$product['id_product']);
                    if (!empty(array_intersect($productCategories, $ruleCategories))) {
                        $categoryMatch = true;
                    }
                }
                if (!empty($ruleManufacturers)) {
                    $pidm = isset($product['id_manufacturer']) ? (int)$product['id_manufacturer'] : (int)(new Product((int)$product['id_product']))->id_manufacturer;
                    if (in_array($pidm, $ruleManufacturers)) {
                        $manufacturerMatch = true;
                    }
                }
            }
        }
        
        return $cityMatch && ($productMatch || $categoryMatch || $manufacturerMatch);
    }

    protected function getAllRules()
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'freeshipping_rules` ORDER BY `date_add` DESC';
        return Db::getInstance()->executeS($sql);
    }

    protected function getActiveRules()
    {
        $now = date('Y-m-d H:i:s');
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'freeshipping_rules` 
                WHERE `active` = 1 
                  AND (`date_start` IS NULL OR `date_start` = "0000-00-00 00:00:00" OR `date_start` = "" OR `date_start` <= "' . pSQL($now) . '")
                  AND (`date_end`   IS NULL OR `date_end`   = "0000-00-00 00:00:00" OR `date_end`   = "" OR `date_end`   >= "' . pSQL($now) . '")
                ORDER BY `date_add` DESC';
        return Db::getInstance()->executeS($sql);
    }

    protected function getRuleProducts($idRule)
    {
        $sql = 'SELECT `id_product` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_products` WHERE `id_rule` = ' . (int)$idRule;
        return array_column(Db::getInstance()->executeS($sql), 'id_product');
    }

    protected function getRuleCategories($idRule)
    {
        $sql = 'SELECT `id_category` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_categories` WHERE `id_rule` = ' . (int)$idRule;
        return array_column(Db::getInstance()->executeS($sql), 'id_category');
    }

    protected function getRuleManufacturers($idRule)
    {
        try {
            $sql = 'SELECT `id_manufacturer` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_manufacturers` WHERE `id_rule` = ' . (int)$idRule;
            $rows = Db::getInstance()->executeS($sql);
            if (!is_array($rows)) { return array(); }
            return array_column($rows, 'id_manufacturer');
        } catch (Exception $e) {
            return array();
        }
    }

    protected function getRuleCities($idRule)
    {
        $sql = 'SELECT `city_name` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_cities` WHERE `id_rule` = ' . (int)$idRule;
        return array_column(Db::getInstance()->executeS($sql), 'city_name');
    }

    protected function getRuleCityIds($idRule)
    {
        $sql = 'SELECT `id_city` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_cities` WHERE `id_rule` = ' . (int)$idRule . ' AND `id_city` IS NOT NULL';
        return array_column(Db::getInstance()->executeS($sql), 'id_city');
    }

    protected function getAddressCityInfo(Address $address)
    {
        $name = isset($address->city) ? $address->city : '';
        $idCity = null;
        try {
            static $hasIdCity = null;
            if ($hasIdCity === null) {
                $hasIdCity = (bool)Db::getInstance()->getValue('SHOW COLUMNS FROM `' . _DB_PREFIX_ . 'address` LIKE "id_city"');
            }
            if ($hasIdCity) {
                $idCity = Db::getInstance()->getValue('SELECT `id_city` FROM `' . _DB_PREFIX_ . 'address` WHERE `id_address` = ' . (int)$address->id);
            }
        } catch (Exception $e) {
            $idCity = null;
        }
        return array('name' => $name, 'id_city' => $idCity ? (int)$idCity : null);
    }

    protected function getFreeCarrier()
    {
        $existingId = (int)Configuration::get('FREESHIP_CARRIER_ID');
        if ($existingId) {
            $carrier = new Carrier($existingId);
            if (Validate::isLoadedObject($carrier) && $carrier->active) {
                return $existingId;
            }
        }

        // Create new carrier
        $carrier = new Carrier();
        $carrier->name = 'Free Shipping';
        $carrier->active = true;
        $carrier->shipping_handling = false;
        $carrier->range_behavior = 0;
        $carrier->shipping_external = true;
        $carrier->need_range = false;
        $carrier->is_module = true;
        $carrier->external_module_name = $this->name;
        $carrier->grade = 0;

        foreach (Language::getLanguages(false) as $lang) {
            $carrier->delay[$lang['id_lang']] = 'Free delivery';
        }

        if ($carrier->add()) {
            // Associate with all groups
            $groups = Group::getGroups(true);
            foreach ($groups as $group) {
                Db::getInstance()->insert('carrier_group', array(
                    'id_carrier' => (int)$carrier->id,
                    'id_group' => (int)$group['id_group']
                ));
            }

            // Associate with all shops
            $shops = Shop::getShops(true, null, true);
            foreach ($shops as $id_shop) {
                Db::getInstance()->insert('carrier_shop', array(
                    'id_carrier' => (int)$carrier->id,
                    'id_shop' => (int)$id_shop
                ));
            }

            Configuration::updateValue('FREESHIP_CARRIER_ID', (int)$carrier->id);
            return (int)$carrier->id;
        }

        return false;
    }

    public function getOrderShippingCost($cart, $shipping_cost)
    {
        $address = new Address($cart->id_address_delivery);
        $city = Tools::strtolower(trim($address->city));
        $applicable = $this->getApplicableRules($cart, $city);
        if (!empty($applicable)) {
            return 0;
        }
        return false;
    }

    public function getOrderShippingCostExternal($params)
    {
        return 0;
    }

    public function hookActionCartSave($params)
    {
        if (!isset($params['cart']) || !($params['cart'] instanceof Cart)) {
            return;
        }
        $cart = $params['cart'];
        $address = new Address($cart->id_address_delivery);
        $city = Tools::strtolower(trim($address->city));
        $applicable = $this->getApplicableRules($cart, $city);
        if (!empty($applicable)) {
            $this->applyFreeShippingCartRule($cart);
        } else {
            $this->removeFreeShippingCartRule($cart);
        }
    }

    protected function applyFreeShippingCartRule(Cart $cart)
    {
        $idRule = $this->getOrCreateCartRuleId();
        if ($idRule) {
            $existing = Db::getInstance()->getValue('SELECT id_cart_rule FROM `' . _DB_PREFIX_ . 'cart_cart_rule` WHERE id_cart = ' . (int)$cart->id . ' AND id_cart_rule = ' . (int)$idRule);
            if (!$existing) {
                $cart->addCartRule((int)$idRule);
                $cart->update();
            }
        }
    }

    protected function removeFreeShippingCartRule(Cart $cart)
    {
        $idRule = (int)Configuration::get('FREESHIP_CART_RULE_ID');
        if ($idRule) {
            $existing = Db::getInstance()->getValue('SELECT id_cart_rule FROM `' . _DB_PREFIX_ . 'cart_cart_rule` WHERE id_cart = ' . (int)$cart->id . ' AND id_cart_rule = ' . (int)$idRule);
            if ($existing) {
                $cart->removeCartRule((int)$idRule);
                $cart->update();
            }
        }
    }

    protected function getOrCreateCartRuleId()
    {
        $existingId = (int)Configuration::get('FREESHIP_CART_RULE_ID');
        if ($existingId) {
            $cr = new CartRule($existingId);
            if (Validate::isLoadedObject($cr) && (int)$cr->free_shipping === 1 && (int)$cr->active === 1) {
                return $existingId;
            }
        }

        $cr = new CartRule();
        foreach (Language::getLanguages(false) as $lang) {
            $cr->name[$lang['id_lang']] = 'Envío Gratis';
        }
        $cr->description = 'Auto-applied free shipping for matching FSBC rules';
        $cr->date_from = date('Y-m-d H:i:s', strtotime('-1 day'));
        $cr->date_to = date('Y-m-d H:i:s', strtotime('+10 years'));
        $cr->quantity = 0;
        $cr->quantity_per_user = 0;
        $cr->minimum_amount = 0;
        $cr->partial_use = 0;
        $cr->code = null;
        $cr->free_shipping = 1;
        $cr->active = 1;
        $cr->highlight = 0;
        $cr->add();

        Configuration::updateValue('FREESHIP_CART_RULE_ID', (int)$cr->id);
        return (int)$cr->id;
    }

    protected function deleteRule($id_rule)
    {
        try {
            $rule = new FreeShippingRule($id_rule);
            if (Validate::isLoadedObject($rule)) {
                return $rule->delete();
            }
        } catch (Exception $e) {
            $this->context->controller->errors[] = $this->l('Error deleting rule: ') . $e->getMessage();
        }
        return false;
    }

    protected function handleAjaxRequest()
    {
        $action = Tools::getValue('action');
        
        switch ($action) {
            case 'searchProducts':
                $this->ajaxSearchProducts();
                break;
            case 'searchCategories':
                $this->ajaxSearchCategories();
                break;
            case 'searchCities':
                $this->ajaxSearchCities();
                break;
            case 'saveRule':
                $this->ajaxSaveRule();
                break;
            case 'deleteRule':
                $this->ajaxDeleteRule();
                break;
            case 'getRule':
                $this->ajaxGetRule();
                break;
            case 'getProductInfo':
                $this->ajaxGetProductInfo();
                break;
            case 'getCategoryInfo':
                $this->ajaxGetCategoryInfo();
                break;
            case 'searchManufacturers':
                $this->ajaxSearchManufacturers();
                break;
            case 'getManufacturerInfo':
                $this->ajaxGetManufacturerInfo();
                break;
            default:
                die(json_encode(array('success' => false, 'message' => 'Invalid action')));
        }
    }

    protected function ajaxSearchProducts()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            die(json_encode(array()));
        }

        try {
            $sql = 'SELECT p.`id_product`, pl.`name`, p.`reference`
                    FROM `' . _DB_PREFIX_ . 'product` p
                    LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (p.`id_product` = pl.`id_product` AND pl.`id_lang` = ' . (int)$this->context->language->id . ')
                    WHERE pl.`name` LIKE "%' . pSQL($query) . '%"
                    OR p.`reference` LIKE "%' . pSQL($query) . '%"
                    ORDER BY pl.`name` ASC
                    LIMIT ' . (int)$limit;

            $products = Db::getInstance()->executeS($sql);
            
            if (!$products) {
                // Return empty array if no products found
                die(json_encode(array()));
            }
            
            $results = array();
            foreach ($products as $product) {
                $label = $product['name'];
                if (!empty($product['reference'])) {
                    $label .= ' [' . $product['reference'] . ']';
                }
                $label .= ' (ID: ' . (int)$product['id_product'] . ')';
                $results[] = array(
                    'id' => (int)$product['id_product'],
                    'text' => $label
                );
            }

            die(json_encode($results));
        } catch (Exception $e) {
            // Log error and return empty array
            PrestaShopLogger::addLog('FreeShipping: Error searching products - ' . $e->getMessage(), 3);
            die(json_encode(array()));
        }
    }

    protected function ajaxSearchCategories()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            die(json_encode(array()));
        }

        try {
            $sql = 'SELECT c.`id_category`, cl.`name`
                    FROM `' . _DB_PREFIX_ . 'category` c
                    LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON (c.`id_category` = cl.`id_category` AND cl.`id_lang` = ' . (int)$this->context->language->id . ')
                    WHERE cl.`name` LIKE "%' . pSQL($query) . '%"
                    AND c.`active` = 1
                    ORDER BY cl.`name` ASC
                    LIMIT ' . (int)$limit;

            $categories = Db::getInstance()->executeS($sql);
            
            if (!$categories) {
                die(json_encode(array()));
            }
            
            $results = array();
            foreach ($categories as $category) {
                $label = $category['name'] . ' (ID: ' . (int)$category['id_category'] . ')';
                $results[] = array(
                    'id' => (int)$category['id_category'],
                    'text' => $label
                );
            }

            die(json_encode($results));
        } catch (Exception $e) {
            PrestaShopLogger::addLog('FreeShipping: Error searching categories - ' . $e->getMessage(), 3);
            die(json_encode(array()));
        }
    }

    protected function ajaxSearchManufacturers()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        if (!$query || strlen($query) < 2) {
            die(json_encode(array()));
        }
        try {
            $sql = 'SELECT `id_manufacturer`, `name` FROM `' . _DB_PREFIX_ . 'manufacturer` WHERE `name` LIKE "%' . pSQL($query) . '%" ORDER BY `name` ASC LIMIT ' . (int)$limit;
            $mans = Db::getInstance()->executeS($sql);
            $results = array();
            foreach ($mans as $m) {
                $results[] = array('id' => (int)$m['id_manufacturer'], 'text' => $m['name'] . ' (ID: ' . (int)$m['id_manufacturer'] . ')');
            }
            die(json_encode($results));
        } catch (Exception $e) {
            PrestaShopLogger::addLog('FreeShipping: Error searching manufacturers - ' . $e->getMessage(), 3);
            die(json_encode(array()));
        }
    }

    protected function ajaxSearchCities()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            die(json_encode(array()));
        }

        try {
            $db = Db::getInstance();
            $results = array();

            // Intentar usar tabla de ciudades del sistema si existe (ps_city)
            $cityTable = _DB_PREFIX_ . 'city';
            $cityTableExists = false;
            try {
                $cityTableExists = (bool)$db->getValue('SELECT 1 FROM `' . pSQL($cityTable) . '` LIMIT 1');
            } catch (Exception $e) {
                $cityTableExists = false;
            }

            if ($cityTableExists) {
                // Asumimos columnas estándar: id_city, name
                $sql = 'SELECT `id_city`, `name` FROM `' . pSQL($cityTable) . '`
                        WHERE `name` LIKE "%' . pSQL($query) . '%"
                        ORDER BY `name` ASC
                        LIMIT ' . (int)$limit;
                $cities = $db->executeS($sql);
                foreach ($cities as $c) {
                    $results[] = array(
                        'id' => (int)$c['id_city'],
                        'text' => $c['name'] . ' (ID: ' . (int)$c['id_city'] . ')'
                    );
                }
            } else {
                // Fallback: ciudades distintas de direcciones
                $sql = 'SELECT DISTINCT `city`
                        FROM `' . _DB_PREFIX_ . 'address`
                        WHERE `city` LIKE "%' . pSQL($query) . '%"
                        AND `deleted` = 0
                        ORDER BY `city` ASC
                        LIMIT ' . (int)$limit;
                $cities = $db->executeS($sql);
                foreach ($cities as $city) {
                    $results[] = array(
                        'id' => $city['city'],
                        'text' => $city['city']
                    );
                }
            }

            die(json_encode($results));
        } catch (Exception $e) {
            PrestaShopLogger::addLog('FreeShipping: Error searching cities - ' . $e->getMessage(), 3);
            die(json_encode(array()));
        }
    }

    protected function ajaxSaveRule()
    {
        $name = Tools::getValue('name');
        $description = Tools::getValue('description');
        $active = (int)Tools::getValue('active', 1);
        $dateStart = Tools::getValue('date_start');
        $dateEnd = Tools::getValue('date_end');
        $products = Tools::getValue('products', array());
        $categories = Tools::getValue('categories', array());
        $cities = Tools::getValue('cities', array());
        $cityIds = Tools::getValue('cities_ids', array());
        $manufacturers = Tools::getValue('manufacturers', array());

        if (empty($name)) {
            die(json_encode(array(
                'success' => false,
                'message' => $this->l('Rule name is required')
            )));
        }

        try {
            // Include the FreeShippingRule class if not already loaded
            if (!class_exists('FreeShippingRule')) {
                require_once dirname(__FILE__) . '/classes/FreeShippingRule.php';
            }

            $rule = new FreeShippingRule();
            $rule->name = $name;
            $rule->description = $description;
            $rule->active = $active;
            $rule->date_start = $this->normalizeDateTime($dateStart);
            $rule->date_end = $this->normalizeDateTime($dateEnd);
            $rule->date_add = date('Y-m-d H:i:s');
            $rule->date_upd = date('Y-m-d H:i:s');

            if ($rule->save()) {
                // Save products
                if (!empty($products)) {
                    $rule->saveProducts($products);
                }

                // Save categories
                if (!empty($categories)) {
                    $rule->saveCategories($categories);
                }

                // Save cities (names and optional ids)
                if (!empty($cities) || !empty($cityIds)) {
                    $rule->saveCities($cities, $cityIds);
                }

                // Save manufacturers
                if (!empty($manufacturers)) {
                    $rule->saveManufacturers($manufacturers);
                }

                die(json_encode(array(
                    'success' => true,
                    'message' => $this->l('Rule saved successfully'),
                    'rule_id' => $rule->id
                )));
            } else {
                die(json_encode(array(
                    'success' => false,
                    'message' => $this->l('Failed to save rule')
                )));
            }
        } catch (Exception $e) {
            die(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    protected function normalizeDateTime($val)
    {
        if (!$val) { return null; }
        $v = trim(str_replace('T', ' ', $val));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $v .= ' 00:00:00'; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $v)) { $v .= ':00'; }
        $shopTzName = Configuration::get('PS_TIMEZONE');
        if (!$shopTzName) { $shopTzName = date_default_timezone_get(); }
        try {
            $shopTz = new DateTimeZone($shopTzName);
            $serverTz = new DateTimeZone(date_default_timezone_get());
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $v, $shopTz);
            if ($dt) {
                $dt->setTimezone($serverTz);
                return pSQL($dt->format('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {}
        return pSQL($v);
    }

    protected function ajaxDeleteRule()
    {
        $id_rule = (int)Tools::getValue('id_rule');
        
        if (!$id_rule) {
            die(json_encode(array(
                'success' => false,
                'message' => $this->l('Invalid rule ID')
            )));
        }

        try {
            if (!class_exists('FreeShippingRule')) {
                require_once dirname(__FILE__) . '/classes/FreeShippingRule.php';
            }

            $rule = new FreeShippingRule($id_rule);
            if (Validate::isLoadedObject($rule)) {
                if ($rule->delete()) {
                    die(json_encode(array(
                        'success' => true,
                        'message' => $this->l('Rule deleted successfully')
                    )));
                } else {
                    die(json_encode(array(
                        'success' => false,
                        'message' => $this->l('Failed to delete rule')
                    )));
                }
            } else {
                die(json_encode(array(
                    'success' => false,
                    'message' => $this->l('Rule not found')
                )));
            }
        } catch (Exception $e) {
            die(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    protected function ajaxGetRule()
    {
        $id_rule = (int)Tools::getValue('id_rule');
        
        if (!$id_rule) {
            die(json_encode(array(
                'success' => false,
                'message' => $this->l('Invalid rule ID')
            )));
        }

        try {
            if (!class_exists('FreeShippingRule')) {
                require_once dirname(__FILE__) . '/classes/FreeShippingRule.php';
            }

            $rule = new FreeShippingRule($id_rule);
            if (Validate::isLoadedObject($rule)) {
                die(json_encode(array(
                    'success' => true,
                    'rule' => array(
                        'id_rule' => $rule->id,
                        'name' => $rule->name,
                        'description' => $rule->description,
                        'active' => $rule->active,
                        'products' => $rule->getProducts(),
                        'categories' => $rule->getCategories(),
                        'cities' => $rule->getCities(),
                        'city_ids' => $rule->getCityIds(),
                        'manufacturers' => $rule->getManufacturers(),
                        'date_start' => $this->formatDateForClient($rule->date_start),
                        'date_end' => $this->formatDateForClient($rule->date_end)
                    )
                )));
            } else {
                die(json_encode(array(
                    'success' => false,
                    'message' => $this->l('Rule not found')
                )));
            }
        } catch (Exception $e) {
            die(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    protected function ajaxGetProductInfo()
    {
        $id_product = (int)Tools::getValue('id_product');
        
        if (!$id_product) {
            die(json_encode(false));
        }

        $product = new Product($id_product, false, $this->context->language->id);
        if (Validate::isLoadedObject($product)) {
            die(json_encode(array(
                'id_product' => $product->id,
                'name' => $product->name,
                'reference' => $product->reference
            )));
        } else {
            die(json_encode(false));
        }
    }

    protected function ajaxGetCategoryInfo()
    {
        $id_category = (int)Tools::getValue('id_category');
        
        if (!$id_category) {
            die(json_encode(false));
        }

        $category = new Category($id_category, $this->context->language->id);
        if (Validate::isLoadedObject($category)) {
            die(json_encode(array(
                'id_category' => $category->id,
                'name' => $category->name
            )));
        } else {
            die(json_encode(false));
        }
    }

    protected function ajaxGetManufacturerInfo()
    {
        $id_manufacturer = (int)Tools::getValue('id_manufacturer');
        if (!$id_manufacturer) {
            die(json_encode(false));
        }
        $row = Db::getInstance()->getRow('SELECT `id_manufacturer`, `name` FROM `' . _DB_PREFIX_ . 'manufacturer` WHERE `id_manufacturer` = ' . (int)$id_manufacturer);
        if ($row) {
            die(json_encode(array('id_manufacturer' => (int)$row['id_manufacturer'], 'name' => $row['name'])));
        }
        die(json_encode(false));
    }
    protected function formatDateForClient($val)
    {
        if (!$val) { return null; }
        $shopTzName = Configuration::get('PS_TIMEZONE');
        if (!$shopTzName) { $shopTzName = date_default_timezone_get(); }
        try {
            $shopTz = new DateTimeZone($shopTzName);
            $serverTz = new DateTimeZone(date_default_timezone_get());
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $val, $serverTz);
            if ($dt) {
                $dt->setTimezone($shopTz);
                return $dt->format('Y-m-d H:i:s');
            }
        } catch (Exception $e) {}
        return $val;
    }
}