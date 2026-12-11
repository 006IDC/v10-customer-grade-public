<?php
namespace addon\six_customer_grade;

use addon\six_customer_grade\service\Grades;
use addon\six_customer_grade\service\Schema;
use think\facade\Db;

final class SixCustomerGrade extends \app\common\lib\Plugin
{
    public $info = [
        'name'=>'SixCustomerGrade',
        'title'=>'V10 用户等级插件（开源版）',
        'description'=>'按客户授予、按商品配置的新购减免',
        'author'=>'006IDC',
        'version'=>'1.1.2',
    ];

    public function install() { Grades::requireSingleProvider(); Schema::install(); return true; }
    public function upgrade()
    {
        Grades::requireSingleProvider();
        $installedVersion = Db::name('plugin')
            ->where('module', 'addon')->where('name', $this->info['name'])->value('version');
        if ($installedVersion !== '1.0.3') {
            Schema::install();
        }
        // 1.0.3 already owns the required schema. Keep the menu change in V10's upgrade transaction.
        $this->repairSavedNavigationLabels();
        return true;
    }

    private function repairSavedNavigationLabels(): void
    {
        $key = 'nav_plugin_addon_six_customer_grade';
        $navIds = Db::name('nav')->where('type', 'admin')->where('module', 'addon')
            ->where('plugin', $this->info['name'])->where('name', $key)
            ->where('url', 'plugin/six_customer_grade/index.htm')->column('id');
        if (!$navIds) {
            return;
        }

        $labels = [];
        foreach (['zh-cn', 'zh-hk', 'en-us'] as $locale) {
            $dictionary = require __DIR__.'/lang/'.$locale.'.php';
            $labels[$locale] = $dictionary[$key];
        }
        $menu = Db::name('menu')->where('type', 'admin')->where('menu_type', 'plugin')
            ->whereIn('nav_id', $navIds)->where('name', $key);
        foreach ((clone $menu)->field('id,name,language')->lock(true)->select() as $row) {
            if ($row['name'] !== $key) {
                continue;
            }
            $language = json_decode((string) $row['language'], true);
            $language = is_array($language) ? $language : [];
            foreach ($labels as $locale => $label) {
                if (($language[$locale] ?? $key) === $key) {
                    $language[$locale] = $label;
                }
            }
            $updated = (clone $menu)->where('id', $row['id'])->where('language', $row['language'])
                ->update([
                    'name' => $labels['zh-cn'],
                    'language' => json_encode($language, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
            if ($updated !== 1) {
                throw new \RuntimeException('客户等级导航已被修改，请重新检查后升级');
            }
        }
    }
    // A temporarily disabled addon must retain assignments and the exact
    // per-item financial history for audit and future rollback.
    public function uninstall() { return true; }

    public function clientDiscountByAmount($event) { return Grades::quote((array)$event); }
    public function beforeOrderCreate($event) { return Grades::before((array)$event); }
    public function afterOrderCreate($event) { return Grades::after((array)$event); }
}
