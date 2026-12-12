<?php
// Run the actual upgrade with a synthetic registry. Unexpected writes fail the test.
namespace app\common\lib { class Plugin {} }
namespace think\facade {
    final class Db
    {
        public static $registry;
        private $table;
        private $filters = [];
        public static function name($table)
        {
            $query = new self();
            $query->table = $table;
            return $query;
        }
        public function where($key, $value) { $this->filters[$key] = $value; return $this; }
        public function value($field)
        {
            if ($this->table !== 'plugin' || $this->filters['name'] !== self::$registry['name']) return null;
            return self::$registry[$field];
        }
        public function getTable() { return 'test_' . $this->table; }
        public static function execute($sql, $params = [])
        {
            if (!preg_match('/^(?:CREATE TABLE IF NOT EXISTS)\b/i', ltrim($sql))
                || strpos($sql, 'addon_six_customer_grade') === false) {
                throw new \RuntimeException('Unexpected upgrade SQL');
            }
        }
        public function whereIn($key, $values) { return $this; }
        public function field($fields) { return $this; }
        public function lock($flag) { return $this; }
        public function column($key) { return [7]; }
        public function select()
        {
            $row = ['id' => 9, 'name' => '自定义客户分级', 'language' => '{"en-us":"Custom"}'];
            return isset($this->filters['name']) && $this->filters['name'] !== $row['name'] ? [] : [$row];
        }
    }
}
namespace {
    use think\facade\Db;
    function config($key) { return $key === 'six_client_care.live_delivery' ? false : 'test_'; }
    require __DIR__ . '/../public/plugins/addon/six_customer_grade/service/Schema.php';
    require __DIR__ . '/../public/plugins/addon/six_customer_grade/SixCustomerGrade.php';

    $plugin = new \addon\six_customer_grade\SixCustomerGrade();
    foreach ([0, 1] as $enabled) {
        $custom = ['custom' => 'site-specific'];
        $expected = ['id' => 7, 'name' => 'SixCustomerGrade', 'version' => '1.1.3',
            'status' => $enabled, 'config' => json_encode($custom)];
        Db::$registry = $expected;
        for ($pass = 0; $pass < 2; $pass++) {
            if ($plugin->upgrade() !== true || Db::$registry !== $expected) {
                throw new RuntimeException('Upgrade changed status or custom settings');
            }
        }
    }
    echo "PASS enabled and disabled upgrades preserve configuration\n";
}
