# RuoYi-PHP BY

**[夸克网盘离线下载](https://pan.quark.cn/s/772b814d11a5)**　将运行包下载到电脑，再上传到目标服务器，按下方部署说明操作。 文件夹内附版本和 SHA-256 校验值。

保留原生 RuoYi Vue 3 管理界面，以 Laravel + MySQL 实现后端的开源后台管理系统。

主要参考 [touensan/ruoyi-go-by](https://github.com/touensan/ruoyi-go-by)，以其 `fbaf4bf` 提交的原生若依主线为前端基准；参考 [RuoYi-Vue](https://gitee.com/y_project/RuoYi-Vue) 的权限与接口约定，以及 [B5LaravelCMF](https://gitee.com/b5net/b5-laravel-cmf) 的 Laravel 后台组织方式。

> **首版定位：PHP 7 兼容基线。** 当前使用 Laravel 8.83，支持范围声明为 PHP 7.3–8.3。PHP 7 和 Laravel 8 已停止官方安全维护，依赖审计仍有已知公告；这不是零漏洞或现代 Laravel 生产基线。请先阅读 [兼容与安全说明](docs/COMPATIBILITY.md)。本项目不宣称已经完成 Go 后端的全部功能等价迁移。

## 当前源码与下载版本

当前稳定包为 [v0.2.0](https://github.com/touensan/ruoyi-php-by/releases/tag/v0.2.0)，包含 v0.1.0 兼容基线及后续统一后台 RBAC。下载包已包含锁定的 Composer 生产依赖和构建后的 Vue 前端；完整对应关系见 [版本与下载状态](docs/VERSIONS.md)。

## 统一后台

本项目与 `ruoyi-xxx-by` 系列统一采用单一后台和 RBAC 权限模型，不拆分用户端、管理端。菜单、路由、页面和接口随角色授权动态控制；管理员继承普通用户基础权限，并叠加管理权限。详见 [架构与权限约定](docs/ARCHITECTURE.md)。

## 已实现

- 登录、可关闭验证码、登录限流、可撤销 Bearer 会话、退出、锁屏解锁。
- 用户、角色、菜单、部门、岗位、字典、参数管理；动态路由、按钮权限和用户数据范围。
- 用户与角色/岗位关联、角色菜单与部门权限分配；关键授权操作限超级管理员。
- 个人资料、密码修改、头像上传；改密或重置后撤销旧会话。
- 通知公告与已读记录、登录日志、操作日志、在线会话管理。
- 聚合站点/支付/邮箱设置；密钥加密保存、响应脱敏、SMTP 测试、易支付 V1/V2 签名链接及回调验签。
- 数据表导入、结构读取、Laravel CRUD 模板预览与 ZIP 下载。
- CSV 导出、用户 CSV 导入；表结构迁移与初始化种子。

边界与尚未移植项见 [功能对照](docs/FEATURES.md)。支付配置功能没有订单账本，不做收款入账；代码生成文件需要开发者审查和配置权限后接入。

## 界面预览

![管理首页](docs/screenshots/dashboard.png)

![系统配置](docs/screenshots/system-settings.png)

## 环境

- PHP 7.3–8.3，Composer 2；扩展：PDO、pdo_mysql、mbstring、openssl、fileinfo、GD、XML、curl、ZIP。
- MySQL 5.7/8.0（默认、部署及 CI 模板数据库）；SQLite 仅用于本地测试。
- Node.js 22、npm（前端构建）。Redis 可选，默认使用文件缓存。

## 准备一台服务器

**如果还没买服务器，我们极力推荐[雨云](https://www.rainyun.com/awa_?s=ruoyiphpby)。**

[![雨云新人优惠，邀请码 awa](docs/images/rainyun-offer.png)](https://www.rainyun.com/awa_?s=ruoyiphpby)

[前往雨云注册](https://www.rainyun.com/awa_?s=ruoyiphpby)（推广链接），邀请码 **`awa`**。注册未满 3 个月并绑定微信的用户可按[活动规则](https://www.rainyun.com/docs/platform/reward/agent)领取首月五折券，适用产品和实际折扣以结算页为准。

## 安装后端

如使用 Release 包，先下载 `ruoyi-php-by-v0.2.0.tar.gz` 与 `SHA256SUMS` 并校验；无需再次执行 Composer 和前端构建。源码方式按下列步骤安装。

先创建专属空数据库与专属 MySQL 账号，不要连接已有业务库。

```bash
git clone https://github.com/touensan/ruoyi-php-by.git
cd ruoyi-php-by
cp .env.example .env
composer install
php artisan key:generate
```

编辑 `.env` 中数据库参数、`APP_URL` 和 `ADMIN_INITIAL_PASSWORD`（至少 12 字符），然后：

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

初始账号为 `admin`，密码是你设置的 `ADMIN_INITIAL_PASSWORD`，仓库没有统一默认登录密码。初始化后从 `.env` 移除该项。重复 seed 会拒绝覆盖已有用户；升级仅执行 `php artisan migrate`。

不要使用 `--ignore-platform-reqs` 作为部署方式；缺失扩展应先补齐。旧版依赖的安全检查不会因为项目测试通过而消失，见兼容说明。

## 运行前端

```bash
cd frontend
cp .env.example .env.development
npm ci
npm run dev
```

访问 `http://127.0.0.1:5173`，开发代理把 `/dev-api` 转到 Laravel `http://127.0.0.1:8000/api`。布局与组件沿用上游，仅调整品牌、接口代理、CSV 格式提示和 PHP 运行时用语。

## 构建与部署

```bash
./scripts/build-frontend.sh
```

前端产物位于 `public/admin/`，访问路径为 `/admin/`；API 位于 `/api/`。Nginx/宝塔运行目录必须指向 `public/`，参见 [部署说明](docs/DEPLOYMENT.md)，不要将项目根目录直接作为站点根目录。

```bash
php artisan test
```

测试使用隔离数据库，默认 SQLite 内存库。MySQL 测试方法与实际验证范围见 [开发记录](docs/DEVELOPMENT.md)。

## 开源

MIT License。保留 Laravel 与 RuoYi 版权声明，详细来源见 [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)。仅公开源码、合成初始化数据和配置模板，不包含业务站点数据或部署凭证。

## CI 模板

[GitHub Actions 配置](docs/ci/github-actions.yml) 包含 PHP 7.3–8.3 和 MySQL 8 测试矩阵。当前发布凭据缺少 GitHub `workflow` 权限，因此没有启用工作流；取得该权限后将模板复制到 `.github/workflows/ci.yml`。已实际运行的验证记录见 `docs/DEVELOPMENT.md`。

问题反馈：[wsygxb@qq.com](mailto:wsygxb@qq.com)

<details>
<summary>微信</summary>

<img src="docs/contact/wechat-feedback.jpg" width="240" alt="微信二维码">

</details>
