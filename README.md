# V10 用户等级插件（开源版）

由零零陆云计算（006IDC）维护的独立客户等级插件，版本 **1.1.0**。用于智简魔方 V10 标准新购流程，安装身份 `SixCustomerGrade / six_customer_grade`。

## 功能

- 管理等级及指定商品的减免比例，比例大于0且小于100%。
- 搜索客户并授予或撤销等级，分别控制查看、创建、编辑、分配和撤销权限。
- 新购报价调用原生 `client_discount_by_amount`；订单减免调用原生订单金额调整接口。
- 停用等级、撤销分配影响之后的报价；保留既有订单和独立应用记录。
- 安装为空，不预置客户、等级、商品、优惠或任何运行数据。

本版不提供自动消费升级、续费等级优惠、推广返佣或旧等级数据迁移。应与其他等级折扣提供者互斥，不能同时启用官方等级或旧自研等级。每次实际报价及分配也检查冲突。

## 安装

目标接口基线为 V10 10.7.5。PHP 7.4 及以上，启用 BCMath、Mbstring 和 PDO MySQL；数据库使用 InnoDB。不同宿主版本须先在独立测试站验证。

1. 备份目标站数据库，停用其他等级折扣提供者。
2. 将发行包中的 `six_customer_grade` 目录放到 `public/plugins/addon/`。
3. 从 V10 原生应用管理安装插件，分配所需管理权限，再打开“用户等级”页面。
4. 新建等级、设置指定商品减免，选择合成测试客户授予等级，分别核报价和订单明细后再用于业务。

不要复制本仓之外的官方文件或修改宿主核心。本插件依赖宿主提供的 Vue、TDesign、Axios 和通用后台组件，不随包再分发它们。

卸载保留本插件四张业务表与历史金额记录，不删除客户和订单。重新安装须核对原有业务数据；本包不提供从旧 `IdcsmartClientLevel` 或 `SixClientLevel` 迁移的功能。

## 验证

运行 `V10_VENDOR=/path/to/vendor V10_TEST_DSN="mysql:unix_socket=/path/to/test.sock;dbname=v10_public_grade_test;charset=utf8mb4" php tests/behavior.php` 验证合成数据。必须使用可销毁的 `v10_public_*` 专用测试库；脚本会重建带 `fixture_` 前缀的表。测试依赖 ThinkPHP 6.0.12、ThinkORM 2.0.52、PDO MySQL 和 BCMath，不含宿主源码。真实数据库验证建表及事务，原生计价与金额接口在此脚本中为明确的合成替身。发行额外使用官方插件管理及权限模型核验，具体范围见 `VALIDATION.md`。

## 许可证

我方原创代码采用 [MIT](LICENSE)。智简魔方 V10 及宿主组件保持各自授权，本项目并非厂商官方插件。详见 [第三方声明](THIRD_PARTY_NOTICES.md)。

## 发行构建

使用本仓已提交源码运行 `python3 tools/build.py --output dist`，生成只含本插件目录的安装 ZIP、逐文件清单和 SHA256SUMS。构建不读取工作树未提交修改，不包含宿主、测试数据或 Git 历史。安装前核验摘要，再将插件目录放入宿主 `public/plugins/addon/`。

版本 1.1.0 的实际验证范围见 [VALIDATION.md](VALIDATION.md)。
