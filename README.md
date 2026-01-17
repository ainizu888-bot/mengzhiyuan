# 梦之源创业投资平台（可运行骨架）

## 说明
- backend：Laravel 10 API（JWT），包含入金确认→资金拆分→九级分润的最小闭环实现与测试。
- frontend：Vue 3（Vite），提供登录与首页概览的最小联调页面。
- 当前版本不包含：提现/转账、消息中心、推广海报等未闭环功能入口。

## 文档
- [需求说明](file:///e:/个人建站/全站文档/mengzhiyuan/docs/需求说明.md)
- [测试验收标准](file:///e:/个人建站/全站文档/mengzhiyuan/docs/测试验收标准.md)
- [部署运维手册](file:///e:/个人建站/全站文档/mengzhiyuan/docs/部署运维手册.md)
- [安全检查清单](file:///e:/个人建站/全站文档/mengzhiyuan/docs/安全检查清单.md)
- [项目实施计划](file:///e:/个人建站/全站文档/mengzhiyuan/docs/项目实施计划.md)
- [系统架构与技术方案](file:///e:/个人建站/全站文档/mengzhiyuan/docs/系统架构与技术方案.md)
- [开发测试与质量检查](file:///e:/个人建站/全站文档/mengzhiyuan/docs/开发测试与质量检查.md)
- [测试环境部署](file:///e:/个人建站/全站文档/mengzhiyuan/docs/测试环境部署.md)
- [使用说明](file:///e:/个人建站/全站文档/mengzhiyuan/docs/使用说明.md)
- [上线部署方案](file:///e:/个人建站/全站文档/mengzhiyuan/docs/上线部署方案.md)
- [Laragon本地开发环境](file:///e:/个人建站/全站文档/mengzhiyuan/docs/Laragon本地开发环境.md)

## 本地启动（开发）
### 后端
- 进入 backend：composer install
- 复制 .env.example 为 .env，执行：\n  - php artisan key:generate\n  - php artisan jwt:secret\n  - php artisan migrate --force\n  - php artisan db:seed --force\n

### 前端
- 进入 frontend：npm install
- 开发环境 API：frontend/.env.development 已默认指向 http://127.0.0.1:8000/api
- 构建：npm run build

## 测试
- 后端：cd backend && php artisan test
