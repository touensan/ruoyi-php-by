# 源码、标签与下载包状态

核对日期：2026-09-08。功能描述按所属版本解读，历史发布说明不代表当前源码。

当前稳定版本为 **v0.2.0**，在 v0.1.0 兼容基线上加入统一后台 RBAC，并提供包含 Composer 生产依赖和 Vue 前端产物的安装包。

| 来源 | 实际含义 |
| --- | --- |
| `v0.2.0` | 当前 Laravel / MySQL 稳定包，含统一后台 RBAC、生产依赖和前端产物 |
| `main` | v0.2.0 发布后继续开发的分支；不会自动改变已发布附件 |
| `v0.1.0` | 历史初版源码快照，不含后续 RBAC 修正；无附加预编译运行包 |

## 获取当前功能

从 [v0.2.0 Release](https://github.com/touensan/ruoyi-php-by/releases/tag/v0.2.0) 下载运行包和 `SHA256SUMS`，校验后按 [README](../README.md) 安装。已有部署升级前先备份并阅读迁移说明。

[Releases](https://github.com/touensan/ruoyi-php-by/releases) 中的附件和 GitHub 自动生成的 Source code ZIP/TAR 均对应其标签，不能因发布页位于列表首位、标记 Latest 或版本号较大，就当成 main 的最新代码。

旧标签保持原样；其内部文档属于历史快照。Release 包内 `BUILD_INFO.json` 记录源码提交、依赖锁文件和前端产物摘要。

## 已核对的标签与附件

| 标签 | 对应源码提交 | 附件 |
| --- | --- | --- |
| [v0.2.0](https://github.com/touensan/ruoyi-php-by/releases/tag/v0.2.0) | 见包内 `BUILD_INFO.json` | ruoyi-php-by-v0.2.0.tar.gz, SHA256SUMS |
| [v0.1.0](https://github.com/touensan/ruoyi-php-by/releases/tag/v0.1.0) | [`caf414a`](https://github.com/touensan/ruoyi-php-by/tree/caf414ab0080d5c5982d583f9736249fefbdbb3c) | 无附加资产；可下载 GitHub 标签源码 |

## 维护约定

新增、移植或撤销功能时，同步 README、FEATURES、开发记忆与本页。发布新包时必须记录源码提交和校验和，并确认二进制、前端与该提交一致。未发布新包时明确标注“源码已实现，旧下载包不包含”，不能把“未真实供应商联调”写成“未实现”，也不能把旧版本局限写成整个语言框架的当前局限。
