# 开发记录与长期项目记忆

## 开始工作前

先读本文件与 `docs/COMPATIBILITY.md`。用户希望前端几乎不变，后端使用 Laravel，数据库继续使用 MySQL，并以 `ruoyi-php-by` 在 GitHub 开源。重要决策、实际验证、开发里程碑和下一步应及时更新此文件，不能只留在聊天中。

## 2026-09-05：v0.1.0 兼容基线

- GitHub：`touensan/ruoyi-php-by`，独立公开仓库，MIT。
- 主要参考固定在 `touensan/ruoyi-go-by@fbaf4bf964912ed972d51217ecd6f50acef692a6`；实际 Git 主线已恢复原生 RuoYi Vue 3，不采用过期网页摘要中的 Whiteyun Vue/积分版本。
- 复用前端、表结构定义及脱敏初始化结构；PHP 后端重新实现，Laravel skeleton 来自 8.x。
- `database/schema/ruoyi.json` 保存上游核心表结构，Laravel migration 创建这些表及会话、公告、生成器附加表；seed 要求自行提供初始密码并拒绝覆盖已有用户。
- 随机 Bearer token 只保存哈希，鉴权时检查账号状态及过期时间；权限与角色每次读取，变更立即生效。用户数据范围限制放在查询及单记录操作前，不能依赖前端按钮隐藏。
- 密钥通过 Laravel Crypt 加密，`APP_KEY` 必须保留并备份；对外响应只显示掩码，不能将掩码二次当作新密钥保存。
- 前端构建发布到 `public/admin`，Vite 生产 base 与 Router base 同为 `/admin/`；API `/api`，开发代理 `/dev-api` 转 `/api`。两者必须同时调整，避免刷新路由或静态资源出错。
- API 保留 RuoYi 的 camelCase 字段和 code/msg/data/rows/total；Axios 接受 4xx 响应进入业务码处理，HTTP 状态仍保留实际错误类型。
- CSV 导入导出明确不兼容 XLSX；代码生成只提供待审查 PHP 模板，不执行任意 SQL/文件路径写入。
- 本版存在旧依赖安全公告；不要把“PHP 8 能运行”误写成“Laravel 8 仍受安全维护”。

## 验证与环境边界

- 功能测试涉及登录、验证码一次性使用、角色权限/数据范围、用户增删改、密码撤销会话、菜单循环、密钥加密与脱敏、无效支付回调、字典、代码生成、CSV、上传、菜单排序和部门移动。
- PHP 7.3、7.4、8.3 的本地验证使用隔离 SQLite；本机缺少 fileinfo，新增上传集成测试在该环境跳过。
- PHP 8.1 + MySQL 5.7.43 在独立临时 MySQL 实例测试；仅使用 Unix socket、关闭 TCP、独立 datadir。加载临时构建的真实 fileinfo 扩展，上传测试在该环境执行。
- 测试通过 `EXPECT_DATABASE=mysql` 断言连接类型，防止 PHPUnit 默认设置掩盖成 SQLite；迁移测试不允许连接生产数据库。
- 曾发现 SQLite 将某些带双引号的不存在列当作字面量，掩盖查询错误。MySQL 回归发现 dict/config 不具备 delete_time，已改为按实际表结构应用条件并补充字典数量断言。
- 本地 PHP 7.4 在一次重跑中发生进程段错误；此前测试通过，后续以 PHP 7.3/8.3 和隔离 PHP 8.1 MySQL 回归交叉核对。不把单次运行异常隐藏为持续稳定保证。
- Vue 构建在资源充足的隔离环境执行，不修改全局 Node/PHP，不重启既有站点服务。前端产物传回后核对 SHA-256。
- 桌面浏览器工具未提供可调用的内嵌浏览器接口，使用已有 Playwright/Chromium 做本地页面与交互验收；截图仅含合成数据。
- 真实商户支付、真实 SMTP 发送、外网 TLS/域名部署未执行。CI 模板覆盖 PHP 7.3–8.3 与 MySQL 8；当前 OAuth 发布授权缺少 workflow scope，GitHub 拒绝含工作流的推送。因此模板仅保存在 docs/ci/github-actions.yml，未启用 GitHub Actions，不宣称云端 CI 通过。

## 后续工作

只按用户的新任务继续。候选事项：受维护 Laravel/PHP 8 主线、定时任务、Redis 管理、生成器更多字段类型与 Vue 模板、支付订单账本及真实网关适配。当前能力和边界以 `FEATURES.md` 为准，不能将候选工作写成已完成。

### 发布前验证记录

- PHP 8.1 + 独立 MySQL 5.7：13 项测试、100 个断言全部通过，包含真实 fileinfo 上传验证。
- PHP 7.3 与 8.3 + SQLite：13 项测试、82 个断言；各跳过 1 项缺少 fileinfo 的上传测试，其余通过。
- PHP 7.3 对应用、路由与数据库 PHP 文件通过语法检查；Composer manifest 校验通过。
- 浏览器使用真实 PHP API、合成管理员数据验证登录及主要页面，截图见 `screenshots/`；没有伪造 API 返回来生成界面。
- 上游生成器默认选择 Java `.vm` 预览标签，已适配为真实 PHP 文件路径和首个返回文件，避免 PHP 模板预览空白。

## 2026-09-05｜统一后台 RBAC（实现与验证完成）

统一架构契约见 [ARCHITECTURE.md](ARCHITECTURE.md)。`admin` 单向继承启用的 `common` 功能授权，服务端菜单、路由、接口与前端权限规则一致；前端全权限判断来自服务端 `*:*:*`，角色全部撤销时同步清空旧权限。

- PHP 8.1.32 + 独立 MySQL 5.7.43：14 项功能测试、132 个断言通过，包含继承、角色/菜单停用和软删除、反向拒绝、显式角色/数据范围不扩大、个人中心共用及逗号分隔权限的一致返回。
- PHP 8.3 + SQLite：14 项、113 个断言；缺少 fileinfo 的 1 项上传测试跳过，该项已在上述 MySQL 环境加载 fileinfo 通过。变更应用文件通过 PHP 7.3 语法检查。
- Node 22.22.3：`npm ci`、7 项 `npm run test:rbac` 和 `npm run build:prod` 通过。未变更 Composer/npm 依赖锁定版本；原有依赖维护风险继续适用。
- 生效角色用于菜单/API 授权，显式角色仍用于编辑及数据范围。权限字符串拆分与服务端校验一致，角色清空时前端清除旧权限。

本次调整公开框架源码与开发约定，不涉及其他业务站点的生产部署。Go/PHP 前端通过权限函数回归和构建；两类账号的真实浏览器场景在同系列 Rust 测试实例执行，不把它描述为三个后端均运行了浏览器验收。

## 2026-09-05｜源码与历史发布状态纠正

- 核对当前源码、历史标签、README/前端说明、功能/部署文档和 GitHub Release。新增 `VERSIONS.md`，明确 main 与标签/附件不会自动同步；历史功能限制保留所属版本，避免将“未联调”误写为“未实现”。
- 审查覆盖全部六条历史 Release，当前源码与历史标签分别说明。本次不创建新标签、不替换下载包，也不改变既有附件校验和；发布页说明与本文档配套维护。
- 本仓库仅文档修正，未改变运行代码或依赖；按文档范围核对链接、版本措辞及历史附件，未重复运行与此改动无关的功能构建。

## 2026-09-08｜v0.2.0 Release 验证

- PHP 8.3 SQLite：14 项测试、113 个断言通过，构建机缺少 fileinfo 的上传用例跳过；同一运行代码此前在 PHP 8.1、MySQL 5.7 与 fileinfo 环境完成 14 项、132 个断言。
- 前端将 Axios、ECharts、js-cookie 与 glob 更新到修复版本；Node 22.22.0 上 7 项 RBAC 测试及生产构建通过，`npm audit --omit=dev` 为 0 项报告。
- 安装包包含 Composer 锁定的生产依赖和构建后的前端，路径与符号链接经过归档安全检查；不含 `.env`、日志、会话、上传、Node 依赖目录或项目记忆。解包后 `php artisan --version` 返回 Laravel 8.83.29。
- Composer 构建机仅因缺少 fileinfo 使用 `--ignore-platform-req=ext-fileinfo`；部署仍强制要求该扩展。Laravel 8 与 Composer 依赖的既有安全公告未因此消失，继续以 `COMPATIBILITY.md` 为准。
- 运行包按源码和构建规格生成不可变缓存，再以只读凭据取回核对；GitHub 附件另行下载验证。发布不代表任何业务站点已部署。
