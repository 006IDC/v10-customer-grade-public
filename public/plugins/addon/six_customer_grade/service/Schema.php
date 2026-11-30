<?php
namespace addon\six_customer_grade\service;

use think\facade\Db;

final class Schema
{
    public static function table(string $name): string
    {
        $table = Db::name($name)->getTable();
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
            throw new \RuntimeException('Invalid configured table prefix');
        }
        return '`'.$table.'`';
    }

    public static function install(): void
    {
        $tables = [];
        foreach (['addon_six_customer_grade', 'addon_six_customer_grade_product',
            'addon_six_customer_grade_client', 'addon_six_customer_grade_application'] as $name) {
            $tables['`'.$name.'`'] = self::table($name);
        }
        foreach ([
            "CREATE TABLE IF NOT EXISTS `addon_six_customer_grade` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `name` varchar(100) NOT NULL,
              `status` tinyint unsigned NOT NULL DEFAULT 0,
              `create_time` int unsigned NOT NULL,
              `update_time` int unsigned NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `addon_six_customer_grade_product` (
              `grade_id` int unsigned NOT NULL,
              `product_id` int unsigned NOT NULL,
              `discount_percent` decimal(5,2) NOT NULL,
              PRIMARY KEY (`grade_id`,`product_id`),
              KEY `product_id` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `addon_six_customer_grade_client` (
              `client_id` int unsigned NOT NULL,
              `grade_id` int unsigned NOT NULL,
              `update_time` int unsigned NOT NULL,
              PRIMARY KEY (`client_id`),
              KEY `grade_id` (`grade_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `addon_six_customer_grade_application` (
              `order_item_id` int unsigned NOT NULL,
              `order_id` int unsigned NOT NULL,
              `client_id` int unsigned NOT NULL,
              `grade_id` int unsigned NOT NULL,
              `discount_amount` decimal(12,2) NOT NULL,
              `create_time` int unsigned NOT NULL,
              PRIMARY KEY (`order_item_id`),
              KEY `order_id` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ] as $sql) {
            Db::execute(strtr($sql, $tables));
        }
    }
}
