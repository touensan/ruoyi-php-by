# RuoYi-PHP BY

先阅读 ai_codex.md 与 docs/DEVELOPMENT.md；重要决策、验证结果与待办及时更新该文件。默认主线程、最小充分验证；禁止提交真实凭证或业务数据。前端以 touensan/ruoyi-go-by 的 fbaf4bf 为基准，尽量保持界面不变。后端 Laravel，MySQL；代码须保持 PHP 7.3 可解析。发布前运行功能测试、前端构建，并核对兼容范围与许可证。

系列架构必须遵循 `docs/ARCHITECTURE.md`：单一后台、同一账号与登录、RBAC 动态控制菜单/路由/页面/接口；`admin` 单向继承 `common` 的功能权限。管理员同时可访问普通用户功能，不建立独立用户端或以非管理员条件排除管理员。保留超级管理员边界，功能权限继承不自动放宽数据范围。

功能变更必须同步 `docs/VERSIONS.md`、README、功能范围和开发记忆；明确 main、历史标签、下载包的区别。旧 Release 说明标明所属版本，不能把历史未实现项当作当前状态；未实现接口不得返回操作成功。
