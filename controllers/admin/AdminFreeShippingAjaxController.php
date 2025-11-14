<?php
require_once _PS_ADMIN_DIR_ . '/../modules/freeshippingbycitycategory/classes/FreeShippingRule.php';

class AdminFreeShippingAjaxController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->json = true;
    }

    public function displayAjaxSearchProducts()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            $this->ajaxRender(json_encode(array()));
            return;
        }

        $sql = 'SELECT p.`id_product`, pl.`name`, p.`reference`
                FROM `' . _DB_PREFIX_ . 'product` p
                LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (p.`id_product` = pl.`id_product` AND pl.`id_lang` = ' . (int)$this->context->language->id . ')
                WHERE pl.`name` LIKE "%' . pSQL($query) . '%"
                OR p.`reference` LIKE "%' . pSQL($query) . '%"
                ORDER BY pl.`name` ASC
                LIMIT ' . (int)$limit;

        $products = Db::getInstance()->executeS($sql);
        
        $results = array();
        foreach ($products as $product) {
            $results[] = array(
                'id' => $product['id_product'],
                'text' => $product['name'] . ' (' . $product['reference'] . ')'
            );
        }

        $this->ajaxRender(json_encode($results));
    }

    public function displayAjaxSearchCategories()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            $this->ajaxRender(json_encode(array()));
            return;
        }

        $sql = 'SELECT c.`id_category`, cl.`name`
                FROM `' . _DB_PREFIX_ . 'category` c
                LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON (c.`id_category` = cl.`id_category` AND cl.`id_lang` = ' . (int)$this->context->language->id . ')
                WHERE cl.`name` LIKE "%' . pSQL($query) . '%"
                AND c.`active` = 1
                ORDER BY cl.`name` ASC
                LIMIT ' . (int)$limit;

        $categories = Db::getInstance()->executeS($sql);
        
        $results = array();
        foreach ($categories as $category) {
            $results[] = array(
                'id' => $category['id_category'],
                'text' => $category['name']
            );
        }

        $this->ajaxRender(json_encode($results));
    }

    public function displayAjaxSearchCities()
    {
        $query = Tools::getValue('q');
        $limit = (int)Tools::getValue('limit', 10);
        
        if (!$query || strlen($query) < 2) {
            $this->ajaxRender(json_encode(array()));
            return;
        }

        // Get existing cities from addresses
        $sql = 'SELECT DISTINCT `city`
                FROM `' . _DB_PREFIX_ . 'address`
                WHERE `city` LIKE "%' . pSQL($query) . '%"
                AND `deleted` = 0
                ORDER BY `city` ASC
                LIMIT ' . (int)$limit;

        $cities = Db::getInstance()->executeS($sql);
        
        $results = array();
        foreach ($cities as $city) {
            $results[] = array(
                'id' => $city['city'],
                'text' => $city['city']
            );
        }

        $this->ajaxRender(json_encode($results));
    }

    public function displayAjaxSaveRule()
    {
        $name = Tools::getValue('name');
        $description = Tools::getValue('description');
        $active = (int)Tools::getValue('active', 1);
        $products = Tools::getValue('products', array());
        $categories = Tools::getValue('categories', array());
        $cities = Tools::getValue('cities', array());

        if (empty($name)) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $this->module->l('Rule name is required')
            )));
            return;
        }

        try {
            $rule = new FreeShippingRule();
            $rule->name = $name;
            $rule->description = $description;
            $rule->active = $active;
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

                // Save cities
                if (!empty($cities)) {
                    $rule->saveCities($cities);
                }

                $this->ajaxRender(json_encode(array(
                    'success' => true,
                    'message' => $this->module->l('Rule saved successfully'),
                    'rule_id' => $rule->id
                )));
            } else {
                $this->ajaxRender(json_encode(array(
                    'success' => false,
                    'message' => $this->module->l('Failed to save rule')
                )));
            }
        } catch (Exception $e) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    public function displayAjaxDeleteRule()
    {
        $id_rule = (int)Tools::getValue('id_rule');
        
        if (!$id_rule) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $this->module->l('Invalid rule ID')
            )));
            return;
        }

        try {
            $rule = new FreeShippingRule($id_rule);
            if (Validate::isLoadedObject($rule)) {
                if ($rule->delete()) {
                    $this->ajaxRender(json_encode(array(
                        'success' => true,
                        'message' => $this->module->l('Rule deleted successfully')
                    )));
                } else {
                    $this->ajaxRender(json_encode(array(
                        'success' => false,
                        'message' => $this->module->l('Failed to delete rule')
                    )));
                }
            } else {
                $this->ajaxRender(json_encode(array(
                    'success' => false,
                    'message' => $this->module->l('Rule not found')
                )));
            }
        } catch (Exception $e) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    public function displayAjaxGetRule()
    {
        $id_rule = (int)Tools::getValue('id_rule');
        
        if (!$id_rule) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $this->module->l('Invalid rule ID')
            )));
            return;
        }

        try {
            $rule = new FreeShippingRule($id_rule);
            if (Validate::isLoadedObject($rule)) {
                $this->ajaxRender(json_encode(array(
                    'success' => true,
                    'rule' => array(
                        'id_rule' => $rule->id,
                        'name' => $rule->name,
                        'description' => $rule->description,
                        'active' => $rule->active,
                        'products' => $rule->getProducts(),
                        'categories' => $rule->getCategories(),
                        'cities' => $rule->getCities()
                    )
                )));
            } else {
                $this->ajaxRender(json_encode(array(
                    'success' => false,
                    'message' => $this->module->l('Rule not found')
                )));
            }
        } catch (Exception $e) {
            $this->ajaxRender(json_encode(array(
                'success' => false,
                'message' => $e->getMessage()
            )));
        }
    }

    public function displayAjaxGetProductInfo()
    {
        $id_product = (int)Tools::getValue('id_product');
        
        if (!$id_product) {
            $this->ajaxRender(json_encode(false));
            return;
        }

        $product = new Product($id_product, false, $this->context->language->id);
        if (Validate::isLoadedObject($product)) {
            $this->ajaxRender(json_encode(array(
                'id_product' => $product->id,
                'name' => $product->name,
                'reference' => $product->reference
            )));
        } else {
            $this->ajaxRender(json_encode(false));
        }
    }

    public function displayAjaxGetCategoryInfo()
    {
        $id_category = (int)Tools::getValue('id_category');
        
        if (!$id_category) {
            $this->ajaxRender(json_encode(false));
            return;
        }

        $category = new Category($id_category, $this->context->language->id);
        if (Validate::isLoadedObject($category)) {
            $this->ajaxRender(json_encode(array(
                'id_category' => $category->id,
                'name' => $category->name
            )));
        } else {
            $this->ajaxRender(json_encode(false));
        }
    }
}