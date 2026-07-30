# HDFZ 校园墙

## 目录结构

```
HDFZwebsite4/
├── themes/
│   └── hdfz-sakura/          # 子主题（依赖父主题 Sakurairo）
├── plugins/
│   ├── hdfz-posts/           # 稿件 CPT
│   ├── hdfz-alumni/          # 校友墙 CPT
│   ├── hdfz-dashboard/       # 统一后台 + 角色 + 表格
│   ├── hdfz-auth/            # 认证
│   ├── hdfz-changelog/       # 版本更新 CPT
│   ├── hdfz-vote/            # 独立投票 CPT
│   └── hdfz-inline-vote/     # 稿件内嵌投票
├── assets/
│   └── uploads-2026/         # 媒体资源
└── docs/                     # 需求文档
```

## 部署

### 父主题

子主题 `hdfz-sakura` 依赖 **Sakurairo**：
https://github.com/mirai-mamori/Sakurairo

### 文件

- `themes/hdfz-sakura/` → `wp-content/themes/hdfz-sakura/`
- `plugins/hdfz-*` → `wp-content/plugins/`

### 启用

后台 → 外观 → 启用 `hdfz-sakura`，插件页启用全部 `hdfz-*` 插件。

## 上传

```cmd
deploy.bat
```
