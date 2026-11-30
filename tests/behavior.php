<?php
/** Synthetic database tests. Native price/amount APIs are explicit test doubles. */
namespace {
    $vendor = getenv('V10_VENDOR');
    if (!$vendor || !is_file($vendor.'/autoload.php')) {
        fwrite(STDERR, "Provide V10_VENDOR pointing to a ThinkPHP vendor directory.\n");
        exit(2);
    }
    require $vendor.'/autoload.php';
}
namespace app\common\model {
    final class ProductModel extends \think\Model {
        protected $name = 'product';
        public static $amount = '100.00';
        public function productCalculatePrice($input) {
            $qty = (int)$input['qty'];
            $discount = \addon\six_customer_grade\service\Grades::quote([
                'client_id'=>101, 'product_id'=>$input['product_id'],
                'scene'=>'host', 'amount'=>self::$amount,
            ]);
            $unit = $discount['data']['discount'] ?? '0.00';
            return ['status'=>200, 'data'=>[
                'price'=>bcmul(self::$amount, (string)$qty, 2),
                'discount'=>$unit,
                'price_client_level_discount'=>bcmul($unit, (string)$qty, 2),
                'price_total'=>bcmul(bcsub(self::$amount, $unit, 2), (string)$qty, 2),
            ]];
        }
    }
    final class OrderModel {
        public static $calls = 0;
        public function updateAmount($input) {
            self::$calls++;
            $row = \think\facade\Db::name('order')->where('id', $input['id'])->find();
            \think\facade\Db::name('order')->where('id', $input['id'])
                ->update(['amount'=>bcadd($row['amount'], $input['amount'], 2)]);
            return ['status'=>200];
        }
    }
}
namespace {
    use addon\six_customer_grade\service\Grades;
    use addon\six_customer_grade\service\Schema;
    use think\facade\Db;

    $vendor = getenv('V10_VENDOR');
    $dsn = getenv('V10_TEST_DSN');
    if (!$vendor || !$dsn || !preg_match('/dbname=(v10_public_[a-z0-9_]+)(?:;|$)/D', $dsn)) {
        fwrite(STDERR, "Provide V10_VENDOR and V10_TEST_DSN for a disposable v10_public_* database.\n");
        exit(2);
    }
    require_once $vendor.'/topthink/framework/src/helper.php';
    $app = new think\App();
    $db = new think\DbManager();
    $db->setConfig(['default'=>'mysql', 'connections'=>['mysql'=>[
        'type'=>'mysql', 'dsn'=>$dsn, 'username'=>getenv('V10_TEST_USER') ?: 'root',
        'password'=>getenv('V10_TEST_PASSWORD') ?: '', 'prefix'=>'fixture_',
        'fields_strict'=>true, 'auto_timestamp'=>false,
    ]]]);
    $app->instance('db', $db);
    think\Model::setEvent($app->event);
    foreach (['Schema', 'Grades'] as $name) {
        require __DIR__.'/../public/plugins/addon/six_customer_grade/service/'.$name.'.php';
    }
    foreach (['plugin','plugin_hook','product','client','order','order_item',
        'addon_six_customer_grade','addon_six_customer_grade_product',
        'addon_six_customer_grade_client','addon_six_customer_grade_application'] as $table) {
        Db::execute('DROP TABLE IF EXISTS `fixture_'.$table.'`');
    }
    foreach ([
        'plugin'=>'id INT PRIMARY KEY AUTO_INCREMENT, module VARCHAR(20), name VARCHAR(100), status INT',
        'plugin_hook'=>'module VARCHAR(20), plugin VARCHAR(100), name VARCHAR(100), status INT',
        'product'=>'id INT PRIMARY KEY, hidden INT, product_id INT',
        'client'=>'id INT PRIMARY KEY',
        'order'=>'id INT PRIMARY KEY, client_id INT, type VARCHAR(20), status VARCHAR(20), amount DECIMAL(12,2)',
        'order_item'=>'id INT PRIMARY KEY, order_id INT, client_id INT, host_id INT, product_id INT, type VARCHAR(20)',
    ] as $table=>$columns) {
        Db::execute('CREATE TABLE `fixture_'.$table.'` ('.$columns.') ENGINE=InnoDB');
    }
    Schema::install();
    Schema::install();
    $checks = 0;
    function check($yes, $label) {
        global $checks;
        if (!$yes) throw new RuntimeException($label);
        $checks++;
    }
    function get_client_id() { return 101; }
    $app->http->name('home');
    Db::name('product')->insertAll([
        ['id'=>201,'hidden'=>0,'product_id'=>0], ['id'=>202,'hidden'=>1,'product_id'=>0],
    ]);
    Db::name('client')->insert(['id'=>101]);
    check(Db::name('addon_six_customer_grade')->count() === 0, 'fresh install must be empty');
    $input = ['name'=>'Fixture grade','status'=>1,'products'=>[['product_id'=>201,'discount_percent'=>'10.00']]];
    $saved = Grades::save($input);
    check($saved['status'] === 200, 'create grade');
    $id = $saved['data']['id'];
    check(Grades::grant(101, $id)['status'] === 200, 'assign customer');
    check(Grades::client(101)['data']['grade_id'] === $id, 'assignment persists');
    $event = ['client_id'=>101,'product_id'=>201,'scene'=>'host','amount'=>'99.99'];
    check(Grades::quote($event)['data']['discount'] === '9.99', 'round down to cents');
    check(Grades::quote(array_replace($event,['scene'=>'renew']))['status'] === 400, 'renewal outside scope');
    check(Grades::quote(array_replace($event,['client_id'=>102]))['status'] === 400, 'foreign client rejected');
    check(Grades::quote(array_replace($event,['amount'=>'0']))['status'] === 400, 'zero quote not discounted');
    check(Grades::save(array_replace($input,['products'=>[['product_id'=>202,'discount_percent'=>'10']]]))['status'] === 400, 'hidden product rejected');
    check(Grades::save(array_replace($input,['products'=>[['product_id'=>201,'discount_percent'=>'100']]]))['status'] === 400, 'full amount rejected');
    Db::name('plugin')->insert(['module'=>'addon','name'=>'IdcsmartClientLevel','status'=>1]);
    check(Grades::quote($event)['status'] === 400, 'registered competing provider rejected without hook');
    check(Grades::grant(101,$id)['status'] === 400, 'conflicting assignment rejected');
    check(Grades::save($input,$id)['status'] === 400, 'conflicting activation rejected');
    Db::name('plugin')->where('name','IdcsmartClientLevel')->update(['status'=>0]);
    Db::name('plugin')->insert(['module'=>'addon','name'=>'AnotherGrade','status'=>1]);
    Db::name('plugin_hook')->insert(['module'=>'addon','plugin'=>'AnotherGrade','name'=>'client_discount_by_amount','status'=>1]);
    check(Grades::quote($event)['status'] === 400, 'unknown active hook provider rejected');
    Db::name('plugin')->where('name','AnotherGrade')->update(['status'=>0]);
    $orderInput = ['client_id'=>101,'cart'=>[['product_id'=>201,'qty'=>2,'config_options'=>[]]]];
    check(Grades::before($orderInput)['status'] === 200, 'new purchase plan');
    Db::name('order')->insert(['id'=>301,'client_id'=>101,'type'=>'new','status'=>'Unpaid','amount'=>'200.00']);
    Db::name('order_item')->insertAll([
        ['id'=>401,'order_id'=>301,'client_id'=>101,'host_id'=>501,'product_id'=>201,'type'=>'host'],
        ['id'=>402,'order_id'=>301,'client_id'=>101,'host_id'=>502,'product_id'=>201,'type'=>'host'],
    ]);
    Db::startTrans();
    try {
        Grades::after(['id'=>301]);
        Db::commit();
    } catch (Throwable $error) { Db::rollback(); throw $error; }
    check(Db::name('order')->where('id',301)->value('amount') === '180.00', 'two purchased hosts conserve discount');
    check(Db::name('addon_six_customer_grade_application')->where('order_id',301)->count() === 2, 'one application per item');
    Grades::after(['id'=>301]);
    check(app\common\model\OrderModel::$calls === 2, 'repeat after event cannot double discount');
    $invalid = $orderInput;
    $invalid['cart'][0]['price'] = '1.00';
    check(Grades::before($invalid)['status'] === 400, 'untrusted submitted price rejected');
    check(Grades::revoke(101)['status'] === 200, 'revoke assignment');
    check(Grades::quote($event)['status'] === 400, 'revoked customer has no discount');
    echo "PASS {$checks} grade behavior checks; real MySQL-compatible storage, synthetic native price/amount APIs\n";
}
