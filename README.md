# V10 用户等级插件（开源版）

**[下载安装包 six_customer_grade-1.1.6.zip](https://github.com/006IDC/v10-customer-grade-public/releases/download/v1.1.6/six_customer_grade-1.1.6.zip)** · [v1.1.6 正式版](https://github.com/006IDC/v10-customer-grade-public/releases/tag/v1.1.6) · [安装说明](docs/INSTALLATION.md) · [兼容范围](docs/COMPATIBILITY.md) · [版本说明](docs/RELEASE-1.1.6.md)

单行享受等级优惠的商品超过 1000 件时，结算会提示减少数量，避免静默按原价下单。普通商品不受这项限制。

与商品拼团共用时建议同时升级到拼团 1.0.9。仅使用独立等级时无需安装拼团。

将安装 ZIP 的内容解压到 V10 根目录下的 `public/plugins/`，保留包内的 `addon/` 目录。进入后台「应用列表」安装并确认已启用。请跳过 GitHub 自动生成的 Source code。

入口文件应为 `public/plugins/addon/six_customer_grade/SixCustomerGrade.php`。与旧等级整合版二选一。启用后配置商品优惠与客户等级。

仅检查已知的等级提供方。误将两个自研版同时启用时，独立版让出折扣，并在后台提示。列表批量查询等级信息。

支持指定10.7.5原包；官方默认 PC 主题同时提供响应式手机 H5。具体已验业务见兼容范围，10.4.6、独立 mobile 与第三方主题未验。同公开旧版走原生本地升级，不用卸载重装代替。


由零零陆云计算（006IDC）维护的独立客户等级插件，版本 **1.1.6**。用于智简魔方 V10 标准新购流程，安装身份 `SixCustomerGrade / six_customer_grade`。

## 功能

- 管理等级及指定商品的减免比例，比例大于0且小于100%。
- 搜索客户并授予或撤销等级，分别控制查看、创建、编辑、分配和撤销权限。
- 新购报价使用原生商品报价、公开优惠码与等级 Hook；订单减免调用原生订单金额调整接口。仅在同一单件券、原价、周期及等级报价均可核对时，补齐其余件的等级减免，不读取其他插件私表或私类。
- 对原生 `host.is_sub=1` 的附属实例不登记等级减免；原生单户一次优惠码只抵首件时，其余实例可继续享有等级优惠。
- 停用等级、撤销分配影响之后的报价；保留既有订单和独立应用记录。
- 安装为空，不预置客户、等级、商品、优惠或任何运行数据。

本版不提供自动消费升级、续费等级优惠、推广返佣或旧等级数据迁移。应与其他等级折扣提供者互斥，不能同时启用官方等级或旧自研等级。每次实际报价及分配也检查冲突。

## 安装

验证基线为 V10 10.7.5。启用 BCMath、Mbstring 和 PDO MySQL；数据库使用 InnoDB。其他宿主版本（包括 10.4.6）尚未验证。

1. 备份目标站数据库，停用其他等级折扣提供者。
2. 将发行包中的 `six_customer_grade` 目录放到 `public/plugins/addon/`。
3. 从 V10 原生应用管理安装插件，分配所需管理权限，再打开“用户等级”页面。
4. 新建等级、设置指定商品减免，先给自己控制的测试客户授予等级，核对报价和待付款订单明细后再用于业务。

本插件依赖宿主提供的 Vue、TDesign、Axios 和通用后台组件，不随包再分发它们。1.1.2 已在**未修补**的原生 PromoCode 4.2.3 前像上验证「一件用单次券、余件用等级」的报价与实际订单；安装 ZIP 不修改厂商文件。旧版独立兼容工具仅留作[历史记录](docs/native-dependency/说明.md)，当前版本无需运行该工具。

卸载保留本插件四张业务表与历史金额记录，不删除客户和订单。重新安装须核对原有业务数据；本包不提供从旧 `IdcsmartClientLevel` 或 `SixClientLevel` 迁移的功能。

## 验证

运行 `V10_VENDOR=/path/to/vendor V10_TEST_DSN="mysql:unix_socket=/path/to/test.sock;dbname=v10_public_grade_test;charset=utf8mb4" php tests/behavior.php` 可验证合成数据；须使用可销毁的 `v10_public_*` 专用测试库。1.1.2 的同一安装包在 PHP 7.4 原生 10.7.5、未修补 PromoCode 4.2.3 上，通过正常报价矩阵和混合购物车实际订单：订单 17 总额 436.80 元，首件原生券与第二件等级各减免 15.60 元，原生订单项合计及客户账单均为 436.80 元。旧1.1.1原生升级、非空业务行保留、启停和卸载重装已验。真实支付、第三方券提供者、外部云开通及生产历史数据不由这些记录外推；详细边界见[兼容范围](docs/COMPATIBILITY.md)。

## 许可证

我方原创代码采用 [MIT](LICENSE)。智简魔方 V10 及宿主组件保持各自授权，本项目并非厂商官方插件。详见 [第三方声明](THIRD_PARTY_NOTICES.md)。

## 发行构建

使用本仓已提交源码运行 `python3 tools/build.py --output dist`，生成含分类目录和本插件的安装 ZIP、逐文件清单和 SHA256SUMS。构建不读取工作树未提交修改，不包含宿主、测试数据或 Git 历史。安装前核验摘要，将安装 ZIP 解压到宿主 `public/plugins/`。

版本 1.1.0 的历史验证范围见 [VALIDATION.md](VALIDATION.md)；1.1.1 的历史整改见[旧记录](docs/remediation-20261210.md)。1.1.2 同包结果见[发行说明](docs/RELEASE-1.1.2.md)。

主线和合并请求在 PHP 7.4、8.3 下运行检查。发布正式版使用 `vX.Y.Z` 标签，候选版使用 `vX.Y.Z-rc.N`。标签须与入口版本、安装包和发行清单一致。只有候选版将 `prerelease` 设为 `true`。
