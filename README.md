# Free Shipping by City, Category & Product Module

## Overview

This enhanced PrestaShop module allows you to configure free shipping rules based on cities, categories, and specific products with a modern, user-friendly interface.

## Features

### 🚀 **Enhanced Features**
- **Product-specific free shipping** - Select individual products for free shipping
- **Category-based rules** - Apply free shipping to entire categories
- **City-based rules** - Define free shipping for specific cities
- **Modern AJAX interface** - Search and select with autocomplete
- **Visual selection** - See selected items with easy removal
- **Rule management** - Create, edit, and delete rules
- **Bulk operations** - Select multiple items efficiently
- **Validation** - Built-in validation and error handling

### 📋 **Rule System**
- **Flexible conditions** - Combine products, categories, and cities
- **Active/inactive rules** - Enable/disable rules as needed
- **Rule descriptions** - Add detailed descriptions for reference
- **Creation timestamps** - Track when rules were created

## Installation

1. **Upload the module** to your PrestaShop `/modules/` directory
2. **Install via Back Office**:
   - Go to Modules > Module Manager
   - Search for "Free Shipping by City, Category & Product"
   - Click "Install"
3. **Configure the module**:
   - Go to Modules > Module Manager
   - Find the module and click "Configure"

## Usage

### Creating a New Rule

1. **Access the module configuration** in your PrestaShop back office
2. **Fill in the basic information**:
   - **Rule Name**: Enter a descriptive name
   - **Description**: Add optional details about the rule
   - **Status**: Set to Active or Inactive

3. **Configure shipping conditions**:
   - **Products**: Search and select specific products
   - **Categories**: Choose entire categories
   - **Cities**: Define which cities qualify

4. **Save the rule** - Click "Save Rule" to activate

### Rule Logic

The module uses **OR logic** within categories and **AND logic** between categories:

- **Products**: Any selected product in the cart triggers free shipping
- **Categories**: Any product from selected categories triggers free shipping
- **Cities**: Delivery address must be in one of the selected cities

**Example**: If you select "Electronics" category and "New York" city, free shipping applies when:
- Cart contains any electronics product AND delivery is to New York

### Managing Rules

- **View all rules** in the rules list table
- **Edit existing rules** by clicking the "Edit" button
- **Delete rules** with the "Delete" button (confirmation required)
- **Enable/disable rules** by changing the status

## Database Structure

The module creates four database tables:

### `PREFIX_freeshipping_rules`
- `id_rule` - Primary key
- `name` - Rule name
- `description` - Rule description
- `active` - Active status (0/1)
- `date_add` - Creation date
- `date_upd` - Last update

### `PREFIX_freeshipping_rule_products`
- `id_rule` - Rule ID
- `id_product` - Product ID

### `PREFIX_freeshipping_rule_categories`
- `id_rule` - Rule ID
- `id_category` - Category ID

### `PREFIX_freeshipping_rule_cities`
- `id_rule` - Rule ID
- `city_name` - City name

## Technical Details

### Hooks Used
- `actionCarrierProcess` - Applies free shipping during checkout
- `displayBackOfficeHeader` - Loads admin assets

### Controllers
- `AdminFreeShippingAjaxController` - Handles AJAX requests
- Main module controller - Manages configuration

### Classes
- `FreeShippingRule` - Object model for rules

## Requirements

- PrestaShop 1.7 or higher
- PHP 7.1 or higher
- MySQL 5.6 or higher

## Troubleshooting

### Free shipping not applying?
1. Check if the rule is **Active**
2. Verify the **delivery address** matches selected cities
3. Ensure **products/categories** in cart match the rule
4. Check if **free shipping carrier** is created and active

### AJAX search not working?
1. Verify **friendly URLs** are enabled
2. Check **browser console** for JavaScript errors
3. Ensure **AJAX controller** is properly registered

### Database errors?
1. Check **PrestaShop logs** in Advanced Parameters > Logs
2. Verify **database permissions** for module tables
3. Ensure **tables were created** during installation

## Support

For issues and feature requests, please check:
1. **PrestaShop error logs**
2. **Browser console** for JavaScript errors
3. **Module configuration** for validation messages

## License

This module is provided as-is for PrestaShop merchants. Use at your own risk and always test in a development environment first.