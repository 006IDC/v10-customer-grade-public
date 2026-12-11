# PromoCode 4.2.3 单件券结果字段兼容工具

**历史工具：等级插件1.1.2无需使用，也不附在1.1.2 Release中。** 1.1.2已在未经修补的PromoCode4.2.3上通过单件券与余件等级的原生订单验收。以下内容仅记录1.1.1时期的独立维护工具及其准确前后像；升级1.1.2不应顺手执行它。

此工具曾处理 V10 10.7.5 配套 PromoCode 4.2.3 的一个已核实问题：原生优惠码验证已得到 `single_user_once`，成功结果却未回传。工具不属于任何等级插件安装 ZIP，安装、升级或启用等级插件都不会执行它。

## 适用前像

- PHP 7.4 CLI；目标参数为含 `public/` 与 `runtime/` 的 V10 站点绝对根目录。
- 唯一目标：`public/plugins/addon/promo_code/model/PromoCodeModel.php`。
- 可修补原件 SHA256：`729c4714e4eccb43cd73e347910ea1765d05efa532f76dca1b4be1fc44a15242`。
- 修补后 SHA256：`be124c4043629e641cb5a3d50978879d52a94abf6415c79b0fa2ad53752e7e7d`。

其他版本、摘要不同或厂商已修改的文件均拒绝；不要改工具中的摘要来跳过检查。本仓不分发厂商原生完整文件，不修改数据库、其他插件或其他文件。厂商提供正式修复后，应优先按厂商升级流程处理。

## 站点维护者显式执行

在维护窗口确认目标站点、维护账号、源码与数据库恢复点。把本工具放在站点外的受控位置，将 `/path/to/V10` 换成该实例的绝对根路径。先运行只读检查，再决定是否应用：

```sh
php7.4 promocode-423-single-user-once.php --check /path/to/V10
php7.4 promocode-423-single-user-once.php --apply /path/to/V10
php7.4 promocode-423-single-user-once.php --check /path/to/V10
php7.4 -l /path/to/V10/public/plugins/addon/promo_code/model/PromoCodeModel.php
```

`--check` 不写文件。`--apply` 仅在准确前像上执行：先将原字节备份到目标站非公开的 `runtime/006idc-native-dependency-compat/PromoCodeModel.php.before-<原件SHA256>`，再保留原文件换行、权限、属主与属组写入修补结果。无法恢复原属主/属组时拒绝替换，改用原属主或有权恢复它们的账号执行。重复应用显示「已修补」且不再写入。前像或生成后像摘要不符时不改目标文件。备份目录不得经Web暴露。

应用后在同一站点核多件报价、下单与最终应付：一件使用原生单件券、其余件按等级计价；另测无券和普通券对照。语法与摘要通过只能证明代码字节正确，不能代替业务验收。

## 回退

先确认应用后没有厂商升级或其他维护覆盖该原生文件。只有当前文件仍为上述后像、备份仍为上述前像时，才按站点恢复流程用备份恢复该单文件原字节和权限，随后重跑PHP语法与业务核对。不要用旧备份覆盖后续厂商更新，也不要通过回退抹掉升级后的新业务记录。
