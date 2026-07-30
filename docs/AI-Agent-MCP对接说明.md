# WordPress AI Agent MCP 对接说明

> 本文档面向后续的 AI agent，说明如何通过 MCP 协议操控校园墙项目的 WordPress 后台。

## 一、整体架构

校园墙项目已集成官方 **Agent Abilities for MCP** 插件（v1.4.3），将 WordPress 站点转换为符合 MCP 2025-11-25 规范的 MCP Server。AI agent（如 Claude、Cursor、TRAE 等）可作为 MCP Client 连接站点，获得 **81 个可治理能力**（abilities），覆盖内容、媒体、菜单、主题、插件等 WordPress 核心功能。

```
┌──────────────┐      MCP/JSON-RPC 2.0       ┌──────────────────┐
│   AI Agent   │  ←─────────────────────────→│   WordPress      │
│  (TRAE等)    │   Streamable HTTP transport  │  + Agent Abilities│
└──────────────┘   Basic Auth (App Password)  │  for MCP 插件     │
                                               └──────────────────┘
```

### 方案选型说明

经对比 4 种主流方案（官方 MCP Adapter、REST API 直接调用、自定义 MCP 插件、TRAE 原生插件），最终选择 **Agent Abilities for MCP 官方插件**，理由：
- WordPress 6.9+ 原生 Abilities API 基础上构建，官方支持
- 默认关闭、最小权限、OAuth/Application Password 双认证
- 完整审计日志、能力自动发现、无需自研 Server

## 二、部署环境

### 本地开发环境

| 项目 | 值 |
|---|---|
| WordPress 版本 | 7.0.2 |
| 站点 URL | `http://localhost:8080` |
| MCP 端点 | `http://localhost:8080/index.php?rest_route=/agent-abilities-for-mcp/mcp` |
| 认证用户 | `admin`（自定义角色 `hdfz_super_admin`） |
| 服务器启动 | `php -S localhost:8080 -t d:\桌面\校园墙项目\wordpress` |

### 云端生产环境

| 项目 | 值 |
|---|---|
| WordPress 版本 | 7.0.1 |
| 站点 URL | `https://misakaservice.top` |
| MCP 端点 | `https://misakaservice.top/wp-json/agent-abilities-for-mcp/mcp` |
| 认证用户 | `lex`（administrator） |
| 服务器 | IP 64.90.1.20，PHP 8.4 + php-fpm |

### 凭证管理

**Application Password 仅在创建时显示一次**，需妥善保存。如需查看或重新生成：
- 本地：`wp-admin → 用户 → 个人资料 → 应用密码`（登录用户 `admin`）
- 云端：`wp-admin → 用户 → 个人资料 → 应用密码`（登录用户 `lex`）

凭证 UUID（可用于撤销）：
- 本地：`2cc87549-4a58-43a8-8577-5508563cb8f7`
- 云端：`b4ccabc5-db25-43e6-b383-108b81a8af8b`

## 三、TRAE MCP 配置

TRAE 的 `.trae/mcp.json` 文件受安全保护，AI 无法直接修改，需通过以下方式添加：

### 添加方式

**方式 1：TRAE UI**（推荐）
- 设置 → MCP → 添加 → 手动添加
- 粘贴配置 JSON
- 设置 → MCP → 启用"项目级 MCP"开关

**方式 2：手动创建文件**
- 在项目根目录 `.trae/` 下创建 `mcp.json`
- 粘贴配置 JSON

### 配置内容

**本地环境**：
```json
{
  "mcpServers": {
    "wordpress-local": {
      "url": "http://localhost:8080/index.php?rest_route=/agent-abilities-for-mcp/mcp",
      "headers": {
        "Authorization": "Basic <BASE64_ENCODED_credentials>",
        "Accept": "application/json, text/event-stream"
      }
    }
  }
}
```

**云端环境**：
```json
{
  "mcpServers": {
    "wordpress-cloud": {
      "url": "https://misakaservice.top/wp-json/agent-abilities-for-mcp/mcp",
      "headers": {
        "Authorization": "Basic <BASE64_ENCODED_credentials>",
        "Accept": "application/json, text/event-stream"
      }
    }
  }
}
```

> **Base64 编码格式**：`base64("用户名:应用密码")`
> 超时配置：可在 headers 中加 `"START_MCP_TIMEOUT_MS": "60000"` 和 `"RUN_MCP_TIMEOUT_MS": "60000"`

## 四、可用能力清单

已启用 **81 个能力**（共 83 个，排除 `aafm/create-user` 和 `aafm/delete-user` 防止越权）。

### 能力分类

| 类别 | 能力前缀 | 示例能力 |
|---|---|---|
| 文章管理 | `aafm/*post*` | `aafm/get-posts`、`aafm/create-post`、`aafm/update-post`、`aafm/trash-post`、`aafm/create-draft` |
| 页面管理 | `aafm/*page*` | `aafm/get-pages`、`aafm/create-page`、`aafm/update-page`、`aafm/delete-page` |
| 分类标签 | `aafm/*term*` | `aafm/get-terms`、`aafm/create-term`、`aafm/update-term`、`aafm/get-term-meta` |
| 媒体库 | `aafm/*media*` | `aafm/upload-media`、`aafm/get-media`、`aafm/set-featured-image`、`aafm/delete-media` |
| 评论管理 | `aafm/*comment*` | `aafm/get-comments`、`aafm/moderate-comment`、`aafm/delete-comment` |
| 用户管理 | `aafm/*user*` | `aafm/get-users`、`aafm/update-user`、`aafm/get-user-meta` |
| 菜单管理 | `aafm/*menu*` | `aafm/list-menus`、`aafm/create-menu`、`aafm/create-menu-item` |
| 主题/模板 | `aafm/*theme*/aafm/*template*` | `aafm/get-active-theme`、`aafm/list-themes`、`aafm/update-template` |
| 站点设置 | `aafm/*site*/aafm/*settings*` | `aafm/get-site-info`、`aafm/get-site-settings`、`aafm/update-site-settings` |
| 自定义 CPT | `aafm/create-cpt-item`、`aafm/update-cpt-item` | 支持项目的 `hdfz_alumni`、`hdfz_post` 等 CPT |
| 审计 | `aafm/get-activity-log` | 查看 MCP 调用日志 |
| 修订版 | `aafm/*revision*` | `aafm/list-revisions`、`aafm/restore-revision` |

### 查看完整能力列表

通过 MCP `tools/list` 方法可获取所有可用工具及其 JSON Schema。

## 五、MCP 调用流程

MCP 协议要求 **初始化握手 → 会话保持 → 工具调用** 三步：

### 1. 初始化（initialize）

```http
POST /wp-json/agent-abilities-for-mcp/mcp
Headers:
  Authorization: Basic <base64>
  Content-Type: application/json
  Accept: application/json, text/event-stream

Body:
{"jsonrpc":"2.0","id":1,"method":"initialize",
 "params":{"protocolVersion":"2025-11-25","capabilities":{},
           "clientInfo":{"name":"your-agent","version":"1.0"}}}
```

**响应头包含 `Mcp-Session-Id`，必须保存用于后续请求。**

### 2. 发送 initialized 通知

```http
POST /wp-json/agent-abilities-for-mcp/mcp
Headers: Authorization、Mcp-Session-Id、Content-Type、Accept

Body:
{"jsonrpc":"2.0","method":"notifications/initialized"}
```

### 3. 列出工具 / 调用工具

**列出工具**：
```json
{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}
```

**调用工具**：
```json
{"jsonrpc":"2.0","id":3,"method":"tools/call",
 "params":{"name":"aafm-get-posts",
           "arguments":{"post_type":"post","per_page":10}}}
```

### 使用 TRAE 内置 MCP 工具

在 TRAE 中配置后，直接对话即可，例如：
- "列出最近的 10 篇文章"
- "创建一篇草稿，标题为 '测试'"
- "上传一张图片到媒体库"
- "列出当前激活的主题"

## 六、项目自定义 CPT

校园墙项目自定义了 2 个 CPT，可通过 `aafm/create-cpt-item`、`aafm/update-cpt-item` 能力操作：

| CPT | 插件 | 用途 |
|---|---|---|
| `hdfz_alumni` | hdfz-alumni | 校友墙（公开访问，无需登录） |
| `hdfz_post` | hdfz-posts | 校园墙稿件 |

**hdfz_alumni 字段**：`author_name`、`grad_year`、`major`、`school`、`tags`

## 七、配置文件位置

### 本地配置

| 文件 | 作用 |
|---|---|
| `wordpress/wp-config.php` | 添加了 `define('WP_ENVIRONMENT_TYPE', 'local')` 启用 HTTP 下的 App Passwords |
| `wordpress/wp-content/mu-plugins/force-app-passwords.php` | mu-plugin，强制启用 Application Passwords |
| `wordpress/wp-content/plugins/agent-abilities-for-mcp/` | MCP 插件目录 |

### 云端配置

| 文件 | 作用 |
|---|---|
| `/var/www/blog/wp-content/mu-plugins/force-app-passwords.php` | 强制启用 Application Passwords |
| `/var/www/blog/wp-content/plugins/agent-abilities-for-mcp/` | MCP 插件目录 |
| WordPress 选项 `aafm_enabled_abilities` | 存储已启用能力列表 |

## 八、安全注意事项

### 已采取的措施
1. **最小权限**：使用应用专用密码而非主密码，可单独撤销
2. **能力限制**：已排除 `create-user` 和 `delete-user`，防止越权操作
3. **角色治理**：MCP 调用每次都重新检查用户 capability，受 WordPress 角色权限约束
4. **审计日志**：每次调用记录到 `aafm_get-activity-log`，可追踪
5. **本地 HTTP 例外**：通过 mu-plugin 强制启用，生产 HTTPS 无需此例外

### 待办事项（重要）

云端服务器曾被入侵（2026-07-30 清理），遗留安全任务：
- **检查 SSH authorized_keys**：是否有攻击者添加的公钥
- **检查 cron 任务**：是否有攻击者植入的定时任务
- **检查 uploads 目录**：`find /var/www/blog/wp-content/uploads -name '*.php'`
- **更换凭证**：数据库密码、lex 用户密码、WordPress auth_key
- **追踪入侵痕迹**：分析 access log 中对 webshell 路径的访问

详见 `security_audit.sh`、`security_check.sql`、`security_cleanup.sql` 脚本。

## 九、故障排除

### MCP 调用返回 401 Unauthorized
- 检查 Base64 编码是否正确：`base64("用户名:密码")`
- 检查密码是否已撤销（wp-admin → 用户 → 应用密码）
- 本地检查服务器是否运行：`php -S localhost:8080 -t wordpress`

### MCP 调用返回 "Missing Mcp-Session-Id header"
- MCP 协议要求先 `initialize` 获取 Session ID，再在后续请求中携带 `Mcp-Session-Id` 头

### tools/list 返回 0 个工具
- 能力未启用，需在 wp-admin → 设置 → Agent Abilities 中启用
- 或通过 PHP 脚本：`update_option('aafm_enabled_abilities', [...])`

### 本地 Application Passwords 不可用
- HTTP 环境需要 `WP_ENVIRONMENT_TYPE=local` 配置
- 或确保 `wp-content/mu-plugins/force-app-passwords.php` 存在
- 检查 `wp_is_application_passwords_available()` 返回值

### 插件函数未定义
- 本地使用了 Junction 目录联接，确保插件源码在 `HDFZwebsite4-main/plugins/` 中
- 云端插件位于 `/var/www/blog/wp-content/plugins/agent-abilities-for-mcp/`

## 十、项目特定功能扩展（未来工作）

当前 81 个能力覆盖 WordPress 核心功能。若需让 agent 操控项目 7 个自定义插件的特有功能（如投票管理、校友墙筛选、稿件审核等），可：

1. **创建 hdfz-mcp 插件**：通过 WordPress 6.9+ Abilities API 注册自定义能力
2. **桥接**：Agent Abilities for MCP 会自动桥接其他插件注册的 abilities 为 MCP 工具
3. **参考**：`aafm_enabled_bridged_abilities` 选项管理桥接的能力

### 待暴露的项目能力（建议）
- `hdfz/create-vote`、`hdfz/cast-vote`（hdfz-vote 插件）
- `hdfz/list-alumni`、`hdfz/filter-alumni`（hdfz-alumni 插件）
- `hdfz/submit-post`、`hdfz/moderate-post`（hdfz-posts 插件）
- `hdfz/get-changelog`（hdfz-changelog 插件）

## 十一、参考资料

- [Agent Abilities for MCP 插件主页](https://wordpress.org/plugins/agent-abilities-for-mcp/)
- [插件文档](https://agentabilitieswp.com/docs/)
- [WordPress MCP Adapter（GitHub）](https://github.com/WordPress/mcp-adapter)
- [Abilities API 介绍](https://blog.wpjam.com/2026/02/13/abilities-api/)
- [MCP 协议规范](https://modelcontextprotocol.io/)
- [TRAE MCP 配置指南](https://docs.trae.cn/ide/add-mcp-servers)
- [Application Passwords 文档](https://developer.wordpress.org/advanced-administration/security/application-passwords/)

---

**文档生成时间**：2026-07-30
**部署完成状态**：本地 ✓ / 云端 ✓
**TRAE 配置状态**：已由用户手动添加
