# 部署模板

## 脚本（可选）
- Linux 预检：`scripts/deploy/preflight-production.sh production backend`
- Linux 后端部署：`scripts/deploy/deploy-backend.sh backend`
- Linux 前端构建：`scripts/deploy/deploy-frontend.sh frontend`

## Nginx
- 参考配置：`nginx-mengzhiyuan.conf`
- 双域名 HTTPS 模板：
  - `nginx-mengzhiyuan-www-https.conf`（www 静态站）
  - `nginx-mengzhiyuan-admin-https.conf`（admin Laravel API）
- 默认把前端静态文件指向：`/var/www/mengzhiyuan/frontend/dist`
- 默认把 `/api/` 反代到后端：`http://127.0.0.1:8000`

## systemd
- 队列 worker：`systemd-mengzhiyuan-queue.service`
- 定时任务：`systemd-mengzhiyuan-schedule.service` + `systemd-mengzhiyuan-schedule.timer`
