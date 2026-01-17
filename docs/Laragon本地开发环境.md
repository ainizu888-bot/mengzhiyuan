# Laragon 本地开发环境维护手册

适用：Windows 本地开发\n
目标：Laragon 随时可用、端口不冲突、服务可一键启动、命令行可直接调用。\n

## 1. 安装与基础配置（Laragon Full）
1) 下载 Laragon Full（建议固定到一个无空格路径）\n
   - 推荐安装目录：D:\\laragon（你当前环境即为该路径）\n
2) 首次启动后确认组件\n
   - Web Server：Apache 或 Nginx（二选一即可）\n
   - Database：MySQL 或 MariaDB（二选一即可）\n
   - PHP：选择与项目匹配的版本（本项目后端要求 PHP 8.1+）\n
   - Composer：Laragon Full 通常已包含\n

## 2. 快速访问（开机启动/桌面快捷方式）
### 桌面快捷方式
- 右键 laragon.exe → 发送到 → 桌面快捷方式\n
- 需要“后台常驻”可在快捷方式属性中设置“最小化运行”。\n

### 开机自启（建议二选一）
- 方式 A：放到“启动”目录\n
  - Win+R → shell:startup → 把 Laragon 快捷方式拖进去\n
- 方式 B：任务计划程序\n
  - 触发器：登录时\n
  - 操作：启动 laragon.exe\n

## 3. 自动启动与端口设置（避免冲突）
### 自动启动
- Laragon 主界面：设置为启动时自动启动服务（Apache/Nginx、MySQL/MariaDB）。\n

### 端口建议（与本项目默认开发端口不冲突）
- Laragon Web（Apache/Nginx）：80 或 8080\n
- 数据库：3306 或 3307\n
- 本项目后端（artisan serve）：8000\n
- 本项目前端（Vite dev）：5173\n

### 冲突排查
- 如果 80 被占用：把 Laragon Web 端口改为 8080\n
- 如果 3306 被占用：把数据库端口改为 3307，并同步更新 backend/.env：\n
  - DB_PORT=3307\n

## 4. 组件更新策略（稳定优先）
### Laragon 自身
- 建议：\n
  - 先备份 C:\\laragon\\data（数据库）与 C:\\laragon\\usr\\（可选）\n
  - 再升级 Laragon\n

### PHP/Composer/MySQL
- 以“稳定版本”为准，升级后必须做一次：\n
  - 后端：composer install / composer test\n
  - 前端：npm install / npm run build\n

## 5. 常用项目快捷启动（本项目一键启动）
仓库已提供脚本，优先使用 Laragon 自带的 PHP/Composer（如检测不到则回退系统环境）：\n
- [Start-Dev.ps1](file:///e:/个人建站/全站文档/mengzhiyuan/scripts/laragon/Start-Dev.ps1)\n
- [Stop-Dev.ps1](file:///e:/个人建站/全站文档/mengzhiyuan/scripts/laragon/Stop-Dev.ps1)\n
\n
使用方式（PowerShell）：\n
1) 启动（后台启动后端与前端）：\n
   - powershell -ExecutionPolicy Bypass -File scripts\\laragon\\Start-Dev.ps1\n
2) 停止（停止该脚本启动的进程）：\n
   - powershell -ExecutionPolicy Bypass -File scripts\\laragon\\Stop-Dev.ps1\n

## 6. 数据库与服务随工具启动自动运行
- 目标：打开 Laragon 后，Apache/Nginx 与 MySQL/MariaDB 自动启动\n
- 验证：\n
  - Laragon 主界面显示服务为 running\n
  - 访问 http://localhost 或 http://localhost:8080 有响应\n
  - 数据库端口可连接（3306/3307）\n

### MySQL 无法启动的快速修复（本地开发）
- 现象：Laragon 启动后 MySQL 不 running，或 mysqld.log 出现系统表缺失/初始化失败\n
- 修复脚本（会备份原数据目录并重建全新 data 目录）：\n
  - powershell -ExecutionPolicy Bypass -File scripts\\laragon\\Fix-MySQL.ps1 -LaragonRoot D:\\laragon -Port 3306\n

### 将 MySQL 收敛为 Laragon 标准启动方式（推荐）
- 目标：MySQL 可由 Laragon UI 直接启动/停止，且启动后 mysqladmin ping 可用\n
- 一键收敛脚本（会：写入标准 my.ini、必要时初始化 data 目录、并以 my.ini 启动验证）：\n
  - powershell -ExecutionPolicy Bypass -File scripts\\laragon\\Apply-MySQL-Standard.ps1 -LaragonRoot D:\\laragon -Port 3306\n

## 7. 环境变量与命令行随时可调用
### 推荐方案（不污染系统环境）
- 通过脚本临时注入 PATH（见 Start-Dev.ps1），避免全局 PATH 混乱。\n

### 需要全局可用时（可选）
在系统环境变量 PATH 中加入（按实际版本调整）：\n
- D:\\laragon\\bin\\php\\php-8.x.x\n
- D:\\laragon\\bin\\composer\n
- D:\\laragon\\bin\\mysql\\mysql-8.x.x\\bin\n
\n
验证（新开终端）：\n
- php -v\n
- composer -V\n
- mysql --version\n
