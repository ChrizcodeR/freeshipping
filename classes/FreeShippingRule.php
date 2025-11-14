<?php

class FreeShippingRule extends ObjectModel
{
    public $id_rule;
    public $name;
    public $description;
    public $active;
    public $date_start;
    public $date_end;
    public $date_add;
    public $date_upd;

    public static $definition = array(
        'table' => 'freeshipping_rules',
        'primary' => 'id_rule',
        'fields' => array(
            'name' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255),
            'description' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml'),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'date_start' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_end' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
        ),
    );

    public function saveProducts($products)
    {
        // Delete existing products
        Db::getInstance()->delete('freeshipping_rule_products', 'id_rule = ' . (int)$this->id);

        // Insert new products
        if (!empty($products)) {
            $values = array();
            foreach ($products as $id_product) {
                $values[] = '(' . (int)$this->id . ', ' . (int)$id_product . ')';
            }
            
            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'freeshipping_rule_products` (`id_rule`, `id_product`) VALUES ' . implode(',', $values);
                return Db::getInstance()->execute($sql);
            }
        }
        
        return true;
    }

    public function saveCategories($categories)
    {
        // Delete existing categories
        Db::getInstance()->delete('freeshipping_rule_categories', 'id_rule = ' . (int)$this->id);

        // Insert new categories
        if (!empty($categories)) {
            $values = array();
            foreach ($categories as $id_category) {
                $values[] = '(' . (int)$this->id . ', ' . (int)$id_category . ')';
            }
            
            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'freeshipping_rule_categories` (`id_rule`, `id_category`) VALUES ' . implode(',', $values);
                return Db::getInstance()->execute($sql);
            }
        }
        
        return true;
    }

    public function saveManufacturers($manufacturers)
    {
        Db::getInstance()->delete('freeshipping_rule_manufacturers', 'id_rule = ' . (int)$this->id);
        if (!empty($manufacturers)) {
            $values = array();
            foreach ($manufacturers as $id_manufacturer) {
                $values[] = '(' . (int)$this->id . ', ' . (int)$id_manufacturer . ')';
            }
            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'freeshipping_rule_manufacturers` (`id_rule`, `id_manufacturer`) VALUES ' . implode(',', $values);
                return Db::getInstance()->execute($sql);
            }
        }
        return true;
    }

    public function saveCities($cities, $cityIds = array())
    {
        // Delete existing cities
        Db::getInstance()->delete('freeshipping_rule_cities', 'id_rule = ' . (int)$this->id);

        // Insert new cities
        if (!empty($cities)) {
            $values = array();
            $count = max(count($cities), count($cityIds));
            for ($i = 0; $i < $count; $i++) {
                $name = isset($cities[$i]) ? pSQL($cities[$i]) : '';
                $idc = isset($cityIds[$i]) ? (int)$cityIds[$i] : 'NULL';
                $values[] = '(' . (int)$this->id . ', ' . $idc . ', "' . $name . '")';
            }
            
            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'freeshipping_rule_cities` (`id_rule`, `id_city`, `city_name`) VALUES ' . implode(',', $values);
                return Db::getInstance()->execute($sql);
            }
        }
        
        return true;
    }

    public function getProducts()
    {
        $sql = 'SELECT `id_product` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_products` WHERE `id_rule` = ' . (int)$this->id;
        return array_column(Db::getInstance()->executeS($sql), 'id_product');
    }

    public function getCategories()
    {
        $sql = 'SELECT `id_category` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_categories` WHERE `id_rule` = ' . (int)$this->id;
        return array_column(Db::getInstance()->executeS($sql), 'id_category');
    }

    public function getManufacturers()
    {
        $sql = 'SELECT `id_manufacturer` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_manufacturers` WHERE `id_rule` = ' . (int)$this->id;
        return array_column(Db::getInstance()->executeS($sql), 'id_manufacturer');
    }

    public function getCities()
    {
        $sql = 'SELECT `city_name` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_cities` WHERE `id_rule` = ' . (int)$this->id;
        return array_column(Db::getInstance()->executeS($sql), 'city_name');
    }

    public function getCityIds()
    {
        $sql = 'SELECT `id_city` FROM `' . _DB_PREFIX_ . 'freeshipping_rule_cities` WHERE `id_rule` = ' . (int)$this->id;
        return array_column(Db::getInstance()->executeS($sql), 'id_city');
    }

    public function delete()
    {
        // Delete related data
        Db::getInstance()->delete('freeshipping_rule_products', 'id_rule = ' . (int)$this->id);
        Db::getInstance()->delete('freeshipping_rule_categories', 'id_rule = ' . (int)$this->id);
        Db::getInstance()->delete('freeshipping_rule_cities', 'id_rule = ' . (int)$this->id);
        Db::getInstance()->delete('freeshipping_rule_manufacturers', 'id_rule = ' . (int)$this->id);

        return parent::delete();
    }
}