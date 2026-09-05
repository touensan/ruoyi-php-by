# PHP 兼容与依赖状态

## 为什么使用 Laravel 8

用户要求保留 PHP 7 与 PHP 8 兼容性。Laravel 8 的框架声明支持 `^7.3 | ^8.0`；现代 Laravel 12 要求 PHP 8.2 起，不能直接满足 PHP 7 需求。本项目代码不使用 PHP 8 专属语法，Composer 平台固定为 PHP 7.3.33，锁定一套旧环境可安装的依赖。

- 本项目声明范围：PHP 7.3–8.3；不支持 PHP 7.0–7.2，不承诺未经验证的 PHP 8.4/8.5。
- PHP 兼容性不等于官方安全维护状态。Laravel 8 安全维护已于 2023-01-24 结束。
- 2026-09-05 的锁文件审计报告：Laravel Framework、league/commonmark 合计 12 条安全公告；SwiftMailer 与 fruitcake/laravel-cors 为已弃用依赖。未忽略或宣称修复这些公告。
- Laravel 公告涉及临时签名 URL、默认邮箱规则和文件校验；commonmark 公告涉及 Markdown 解析。本项目不提供临时签名 URL 或不可信 Markdown 渲染入口，但这不能代替升级框架。
- 不建议把本兼容基线直接作为新的公网生产部署。需要受维护 Laravel 的部署，应另行完成 PHP 8.2+ 框架升级和完整回归，不能只改 Composer 版本号。

## 安装约束

`composer install` 使用锁文件；不同 Composer 版本可能对有安全公告的依赖报错或阻止解析。请查看报告，不要全局关闭安全检查或随意重新解析旧依赖。本项目记录的是兼容实现，而非有安全维护承诺的 Laravel 分支。

项目开发机缺少 fileinfo，开发阶段在本地临时忽略该单一扩展要求安装依赖；部署文档要求完整扩展，且另外在隔离运行时加载真实 fileinfo 扩展验证。此临时开发手段不是部署步骤。

## 官方参考

- [Laravel 8 版本说明](https://laravel.com/docs/8.x/releases)
- [Laravel 8 Composer 约束](https://github.com/laravel/framework/blob/8.x/composer.json)
- [Laravel 12 Composer 约束](https://github.com/laravel/framework/blob/12.x/composer.json)
