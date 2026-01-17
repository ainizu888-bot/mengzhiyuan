<!DOCTYPE html>
<html lang="zh-CN">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>本地 API 文档</title>
    <meta name="description" content="mengzhiyuan 本地开发 API 文档与测试说明" />
    <style>
      body { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji"; margin: 0; padding: 24px; line-height: 1.6; }
      a { color: #2563eb; text-decoration: none; }
      a:hover { text-decoration: underline; }
      code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
      pre { background: #0b1220; color: #e5e7eb; padding: 12px 14px; border-radius: 10px; overflow: auto; }
      .wrap { max-width: 980px; margin: 0 auto; }
      .muted { color: #6b7280; }
      h1 { margin: 0 0 8px; }
      h2 { margin: 28px 0 8px; }
      .card { border: 1px solid #e5e7eb; border-radius: 14px; padding: 16px; margin-top: 12px; }
      .grid { display: grid; gap: 12px; }
      @media (min-width: 900px) { .grid { grid-template-columns: 1fr 1fr; } }
      .k { font-weight: 700; }
    </style>
  </head>
  <body>
    <div class="wrap">
      <h1>本地 API 文档</h1>
      <div class="muted">后端服务默认：<code>http://127.0.0.1:8000</code>；前端默认：<code>http://127.0.0.1:5173</code></div>

      <h2>快速检查</h2>
      <div class="card">
        <div class="k">公开接口（无需登录）</div>
        <ul>
          <li><a href="http://127.0.0.1:8000/api/projects/public" target="_blank" rel="noreferrer">GET /api/projects/public</a></li>
          <li><a href="http://127.0.0.1:8000/api/invest-page" target="_blank" rel="noreferrer">GET /api/invest-page</a></li>
        </ul>
        <div class="k">SEO 静态页</div>
        <ul>
          <li><a href="http://127.0.0.1:8000/invest" target="_blank" rel="noreferrer">GET /invest（HTML 直出）</a></li>
        </ul>
      </div>

      <h2>认证（JWT）</h2>
      <div class="card">
        <div class="muted">登录接口成功后返回 token，后续请求加 Authorization: Bearer &lt;token&gt;</div>
        <div class="grid">
          <div>
            <div class="k">PowerShell 示例</div>
            <pre>$login = @{ email='platform@dreamorigin.com'; password='platform_2024' } | ConvertTo-Json
$res = Invoke-RestMethod -Method Post -Uri 'http://127.0.0.1:8000/api/auth/login' -ContentType 'application/json' -Body $login
$token = $res.data.token
$headers = @{ Authorization = "Bearer $token" }
Invoke-RestMethod -Method Get -Uri 'http://127.0.0.1:8000/api/projects/mine' -Headers $headers</pre>
          </div>
          <div>
            <div class="k">curl 示例</div>
            <pre>curl -s -X POST 'http://127.0.0.1:8000/api/auth/login' \
  -H 'Content-Type: application/json' \
  -d '{"email":"platform@dreamorigin.com","password":"platform_2024"}'</pre>
          </div>
        </div>
      </div>

      <h2>项目相关</h2>
      <div class="card">
        <div class="k">申请项目（需登录）</div>
        <pre>POST /api/projects
Content-Type: multipart/form-data
fields: name, description, plan_file(optional)</pre>

        <div class="k">项目详情（公开/受控）</div>
        <pre>GET /api/projects/{id}</pre>
      </div>

      <h2>投资页内容管理（管理员）</h2>
      <div class="card">
        <div class="muted">管理员权限：当前实现为 user_id=1</div>
        <pre>GET  /api/admin/invest-page
PUT  /api/admin/invest-page
POST /api/admin/invest-page/publish
POST /api/admin/invest-page/upload-image (form-data: file)</pre>
        <div class="muted">前端展示页：<a href="http://127.0.0.1:5173/invest" target="_blank" rel="noreferrer">/invest</a>（读取已发布内容）</div>
      </div>

      <h2>常见问题</h2>
      <div class="card">
        <div class="k">登录返回 5000（服务器繁忙）</div>
        <div class="muted">通常是 JWT_SECRET 未配置导致，执行：</div>
        <pre>php artisan jwt:secret --force</pre>
        <div class="k">数据库连接失败（SQLSTATE[HY000] [2002]）</div>
        <div class="muted">确认 MySQL 服务已启动、.env 的 DB_HOST/PORT/DB_DATABASE 正确，并执行：</div>
        <pre>php artisan migrate</pre>
      </div>
    </div>
  </body>
</html>

