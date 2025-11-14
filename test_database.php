<?php
// Test script to verify database connection and data retrieval

// Include PrestaShop configuration
require_once dirname(__FILE__) . '/../../../../config/config.inc.php';

// Test database connection
echo "=== Database Connection Test ===\n";
echo "Database Host: " . _DB_SERVER_ . "\n";
echo "Database Name: " . _DB_NAME_ . "\n";
echo "Database User: " . _DB_USER_ . "\n";

// Test basic query
try {
    $products = Db::getInstance()->executeS('SELECT COUNT(*) as total FROM `' . _DB_PREFIX_ . 'product`');
    echo "Total products: " . $products[0]['total'] . "\n";
    
    $categories = Db::getInstance()->executeS('SELECT COUNT(*) as total FROM `' . _DB_PREFIX_ . 'category` WHERE active = 1');
    echo "Active categories: " . $categories[0]['total'] . "\n";
    
    $cities = Db::getInstance()->executeS('SELECT COUNT(DISTINCT city) as total FROM `' . _DB_PREFIX_ . 'address` WHERE deleted = 0');
    echo "Unique cities: " . $cities[0]['total'] . "\n";
    
    echo "\n=== Sample Data Test ===\n";
    
    // Test product search
    $sampleProducts = Db::getInstance()->executeS('
        SELECT p.id_product, pl.name, p.reference 
        FROM `' . _DB_PREFIX_ . 'product` p
        LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (p.id_product = pl.id_product AND pl.id_lang = 1)
        WHERE pl.name LIKE "%shirt%"
        LIMIT 5
    ');
    
    echo "Sample products (searching for 'shirt'):\n";
    foreach ($sampleProducts as $product) {
        echo "- ID: " . $product['id_product'] . ", Name: " . $product['name'] . ", Reference: " . $product['reference'] . "\n";
    }
    
    // Test category search
    $sampleCategories = Db::getInstance()->executeS('
        SELECT c.id_category, cl.name 
        FROM `' . _DB_PREFIX_ . 'category` c
        LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON (c.id_category = cl.id_category AND cl.id_lang = 1)
        WHERE cl.name LIKE "%clothes%"
        LIMIT 5
    ');
    
    echo "\nSample categories (searching for 'clothes'):\n";
    foreach ($sampleCategories as $category) {
        echo "- ID: " . $category['id_category'] . ", Name: " . $category['name'] . "\n";
    }
    
    // Test city search
    $sampleCities = Db::getInstance()->executeS('
        SELECT DISTINCT city 
        FROM `' . _DB_PREFIX_ . 'address` 
        WHERE deleted = 0 AND city LIKE "%new%"
        LIMIT 5
    ');
    
    echo "\nSample cities (searching for 'new'):\n";
    foreach ($sampleCities as $city) {
        echo "- " . $city['city'] . "\n";
    }
    
    echo "\n=== Module Tables Test ===\n";
    
    // Check if module tables exist
    $tables = Db::getInstance()->executeS('SHOW TABLES LIKE "' . _DB_PREFIX_ . 'freeshipping_%"');
    echo "Module tables found: " . count($tables) . "\n";
    foreach ($tables as $table) {
        echo "- " . array_values($table)[0] . "\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";