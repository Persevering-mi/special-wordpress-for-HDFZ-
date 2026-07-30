=== HDFZ 校友墙 ===
Contributors: byh
Tags: alumni, 校友墙, campus
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later

海大附中校园墙——校友墙模块（纯展示），注册 hdfz_alumni CPT，提供浏览/发布/筛选/统计接口。

== Description ==

校友墙是海大附中校园墙第一阶段的核心模块之一，用于展示校友寄语。

功能：
* 注册 `hdfz_alumni` 自定义文章类型
* 登录用户可浏览、发布校友寄语
* 按专业、毕业年份筛选
* 按专业/年份统计归类（SQL 聚合）
* 发布前违禁词检测（需 hdfz-wordfilter 插件）
* 未登录用户不可见校友墙
* 激活时自动创建用户政策 & 隐私政策页面

= 短代码 =

使用 `[hdfz_alumni_wall]` 在任意页面渲染校友墙。

= 依赖 =

* WordPress 6.0+
* PHP 8.0+
* hdfz-wordfilter（违禁词过滤，可选）

== Installation ==

1. 将 `hdfz-alumni` 文件夹上传到 `/wp-content/plugins/`
2. 在 WordPress 后台启用插件
3. 创建一个新页面，内容填入 `[hdfz_alumni_wall]`
4. 用户政策 & 隐私政策页面会自动创建

== Changelog ==

= 1.0.0 =
* 初始版本
* 校友墙 CPT、REST/AJAX API、前端列表与发布表单
* 用户政策 & 隐私政策页面自动创建
