CREATE TABLE IF NOT EXISTS `PREFIX_freeshipping_rules` (
    `id_rule` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    `date_start` DATETIME DEFAULT NULL,
    `date_end` DATETIME DEFAULT NULL,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_rule`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `PREFIX_freeshipping_rule_products` (
    `id_rule` INT(11) UNSIGNED NOT NULL,
    `id_product` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`id_rule`, `id_product`),
    KEY `idx_id_product` (`id_product`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `PREFIX_freeshipping_rule_categories` (
    `id_rule` INT(11) UNSIGNED NOT NULL,
    `id_category` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`id_rule`, `id_category`),
    KEY `idx_id_category` (`id_category`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `PREFIX_freeshipping_rule_cities` (
    `id_rule` INT(11) UNSIGNED NOT NULL,
    `id_city` INT(11) UNSIGNED NULL,
    `city_name` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id_rule`, `city_name`),
    KEY `idx_city_name` (`city_name`),
    KEY `idx_id_city` (`id_city`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `PREFIX_freeshipping_rule_manufacturers` (
    `id_rule` INT(11) UNSIGNED NOT NULL,
    `id_manufacturer` INT(11) UNSIGNED NOT NULL,
    PRIMARY KEY (`id_rule`, `id_manufacturer`),
    KEY `idx_id_manufacturer` (`id_manufacturer`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;