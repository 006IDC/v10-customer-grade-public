## 独立用户等级 v1.1.4（正式版）

本次将已经验证的同版本安装包转为正式版。安装内容和 SHA-256 保持不变，已安装用户无需重复安装。

**[下载安装包 six_customer_grade-1.1.4.zip](https://github.com/006IDC/v10-customer-grade-public/releases/download/v1.1.4/six_customer_grade-1.1.4.zip)** · [安装说明](https://github.com/006IDC/v10-customer-grade-public/blob/main/docs/INSTALLATION.md) · [兼容范围](https://github.com/006IDC/v10-customer-grade-public/blob/main/docs/COMPATIBILITY.md)

仅检查已知的等级提供方。误将两个自研版同时启用时，独立版让出折扣，并在后台提示。列表批量查询等级信息。

与旧等级整合版二选一。启用后配置商品优惠与客户等级。

将安装 ZIP 的内容解压到 V10 根目录下的 `public/plugins/`，保留包内的 `addon/` 目录。进入后台「应用列表」安装并确认已启用。

入口文件应为 `public/plugins/addon/six_customer_grade/SixCustomerGrade.php`。

同一插件从 1.1.3 升级时，先备份原目录和数据库，按上面的目录覆盖本插件文件，在后台选择「本地升级」，核对版本和原配置。不要卸载重装或替换整个分类目录。

已在 V10 10.7.5 隔离环境验证新装、启停和从 v1.1.3 本地升级。用附件 `SHA256SUMS.txt` 核对安装 ZIP。GitHub 自动生成的 Source code 仅供查看源码。
