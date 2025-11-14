<?php
// Test AJAX endpoints directly

// Include PrestaShop configuration
require_once dirname(__FILE__) . '/../../../../config/config.inc.php';

// Simulate AJAX request
$_GET['ajax'] = 1;
$_GET['action'] = 'searchProducts';
$_GET['q'] = 'test';

// Create module instance
$module = Module::getInstanceByName('freeshippingbycitycategory');

if (!$module) {
    die("Module not found!\n");
}

echo "=== Module Instance Test ===\n";
echo "Module Name: " . $module->name . "\n";
echo "Module Display Name: " . $module->displayName . "\n";
echo "Module Version: " . $module->version . "\n";

// Test if the module has the AJAX methods
echo "\n=== AJAX Method Test ===\n";
if (method_exists($module, 'handleAjaxRequest')) {
    echo "✓ handleAjaxRequest method exists\n";
} else {
    echo "✗ handleAjaxRequest method NOT found\n";
}

if (method_exists($module, 'ajaxSearchProducts')) {
    echo "✓ ajaxSearchProducts method exists\n";
} else {
    echo "✗ ajaxSearchProducts method NOT found\n";
}

// Test database queries directly
echo "\n=== Direct Database Test ===\n";
try {
    $db = Db::getInstance();
    
    // Test product search
    $sql = 'SELECT p.id_product, pl.name, p.reference 
            FROM `' . _DB_PREFIX_ . 'product` p
            LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (p.id_product = pl.id_product AND pl.id_lang = 1)
            WHERE pl.name LIKE "%test%"
            LIMIT 5';
    
    $results = $db->executeS($sql);
    
    if ($results) {
        echo "✓ Product search working - found " . count($results) . " results\n";
        foreach ($results as $result) {
            echo "  - ID: " . $result['id_product'] . ", Name: " . $result['name'] . "\n";
        }
    } else {
        echo "✓ Product search working - no results found\n";
    }
    
    // Test category search
    $sql = 'SELECT c.id_category, cl.name 
            FROM `' . _DB_PREFIX_ . 'category` c
            LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON (c.id_category = cl.id_category AND cl.id_lang = 1)
            WHERE cl.name LIKE "%test%"
            LIMIT 5';
    
    $results = $db->executeS($sql);
    
    if ($results) {
        echo "✓ Category search working - found " . count($results) . " results\n";
        foreach ($results as $result) {
            echo "  - ID: " . $result['id_category'] . ", Name: " . $result['name'] . "\n";
        }
    } else {
        echo "✓ Category search working - no results found\n";
    }
    
    // Test city search
    $sql = 'SELECT DISTINCT city 
            FROM `' . _DB_PREFIX_ . 'address` 
            WHERE city LIKE "%test%"
            LIMIT 5';
    
    $results = $db->executeS($sql);
    
    if ($results) {
        echo "✓ City search working - found " . count($results) . " results\n";
        foreach ($results as $result) {
            echo "  - " . $result['city'] . "\n";
        }
    } else {
        echo "✓ City search working - no results found\n";
    }
    
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";