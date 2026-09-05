# 部署

先确认 [源码与下载版本](VERSIONS.md)。按当前 main 文档升级需要当前源码构建的后端和前端；历史标签/旧包不会随 main 更新。

先阅读 COMPATIBILITY.md 的旧版依赖状态。以下仅说明运行方式，不代表安全审计通过。

1. 创建独立 MySQL 数据库及用户；在项目内配置 `.env`，保持 `APP_DEBUG=false`。
2. 安装 PHP 扩展与 Composer 依赖，执行 `key:generate`、首次 `migrate --seed`、`storage:link`。
3. 构建前端到 `public/admin`；配置站点根目录为项目 `public`。
4. PHP 运行用户需要写 `storage/` 和 `bootstrap/cache/`；其他源码不应可写。不要使用递归 777。
5. 通过 HTTPS 部署，`APP_URL` 为可信公开地址，用于生成回调链接。反向代理信任范围需按实际网络配置，不信任任意请求的 Forwarded Host。

Nginx 示例（PHP socket 仅为示例，按安装环境替换）：

```nginx
server {
    listen 80;
    server_name example.com;
    root /srv/ruoyi-php-by/public;
    index index.php;

    location /admin/ {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
    location ~ \.php$ { return 404; }
    location ~ /\. { deny all; }
}
```

仅 `/index.php` 允许执行 PHP，上传目录不得运行脚本。不要复制开发 SQLite、日志、真实 `.env` 或密钥到公开仓库。

后续更新先备份专属数据库与 `.env`，安装锁定依赖、执行 `php artisan migrate` 并重新构建前端。不要在有数据的数据库再次执行 seed、`migrate:fresh` 或测试套件。
