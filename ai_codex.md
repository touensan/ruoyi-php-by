# RuoYi-PHP BY 长期记忆入口

新对话先阅读 [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md)、[兼容说明](docs/COMPATIBILITY.md) 和 [功能范围](docs/FEATURES.md)。重要项目事实、技术决策、开发里程碑、验证结果和未完成事项及时更新 `docs/DEVELOPMENT.md`，不要只保留在对话中。不要写入真实密码、密钥、服务器私有信息或用户业务数据。

项目：`touensan/ruoyi-php-by`。前端以 `ruoyi-go-by@fbaf4bf` 为基准，尽量保留；后端 Laravel，数据库 MySQL。当前为 PHP 7 兼容基线，依赖风险必须明确披露。

## 2026-09-05｜统一后台与角色继承

用户明确要求整个 `ruoyi-xxx-by` 系列不拆分用户端和管理端，采用同一后台及 RBAC。`admin` 单向继承启用的 `common` 功能授权；超级管理员全权限与显式角色数据范围保持原边界。生效授权和显式角色分配分开，前端、菜单/路由及接口规则一致。详细契约见 `docs/ARCHITECTURE.md`；实现及验证已完成，详细结果与命令见 `docs/DEVELOPMENT.md`。

## 2026-09-05｜版本与功能说明纠正

当前源码与旧 Release/附件分开记录在 `docs/VERSIONS.md`。历史发布说明仅适用于其标签；未真实供应商联调不等于未实现。以后每次改变功能必须同步版本状态与文档，旧标签和下载附件不得被文案修改冒充为新版本。

## 2026-09-08｜v0.2.0 Release

用户要求发布最新 main 对应下载包。v0.2.0 包含统一后台 RBAC、锁定的 Composer 生产依赖和构建后的 Vue 前端；发布前更新 Axios、ECharts、js-cookie 与 glob，以清除本轮发现的前端生产依赖公告。包内 `BUILD_INFO.json` 记录源码与产物摘要。旧 v0.1.0 保持历史状态。实际发布地址、附件 SHA-256 和本轮验证结果以 GitHub Release 与 `docs/DEVELOPMENT.md` 的最新记录为准；本次不部署任何业务站。
