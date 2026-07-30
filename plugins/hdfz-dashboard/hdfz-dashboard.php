<?php
/**
 * Plugin Name: HDFZ Dashboard
 * Description: 校园墙统一后台：墙管理表格、角色权限、简化编辑、回收站。
 * Version: 1.0.1
 * Author: 方博毅
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HDFZ_DASHBOARD_PATH', plugin_dir_path(__FILE__));
define('HDFZ_DASHBOARD_URL', plugin_dir_url(__FILE__));

// 加载子模块
require_once HDFZ_DASHBOARD_PATH . 'includes/class-roles.php';
require_once HDFZ_DASHBOARD_PATH . 'includes/class-admin-menu.php';
require_once HDFZ_DASHBOARD_PATH . 'includes/class-wall-list-table.php';
require_once HDFZ_DASHBOARD_PATH . 'includes/class-wall-table.php';
require_once HDFZ_DASHBOARD_PATH . 'includes/class-simple-forms.php';

add_action('plugins_loaded', function () {
    HDFZ_Roles::register();
    HDFZ_Admin_Menu::register();
    HDFZ_Simple_Forms::register();
});

// 禁用区块编辑器，使用经典编辑器（更像 Word）
add_filter('use_block_editor_for_post_type', '__return_false', 10, 2);
add_filter('gutenberg_use_widgets_block_editor', '__return_false');
add_filter('use_widgets_block_editor', '__return_false');

// 隐藏 admin bar（前台顶部黑条）
add_filter('show_admin_bar', '__return_false');

// ============================================================
// 编辑器增强
// ============================================================

// 加载 TinyMCE 增强插件
add_filter('mce_external_plugins', function ($plugins) {
    $plugins['hdfz_editor_enhance'] = HDFZ_DASHBOARD_URL . 'assets/js/editor-enhance.js';
    return $plugins;
});

// 添加自定义工具栏按钮
add_filter('mce_buttons', function ($buttons) {
    $buttons[] = 'hdfz_insert_image';
    return $buttons;
});

// ============================================================
// Markdown 双栏编辑器
// ============================================================
add_action('add_meta_boxes', 'hdfz_register_markdown_meta_box');
function hdfz_register_markdown_meta_box() {
    $screens = array('hdfz_post', 'hdfz_changelog', 'page', 'post');
    foreach ($screens as $screen) {
        add_meta_box(
            'hdfz_md_box',
            '📝 Markdown 编辑器（双栏实时预览）',
            'hdfz_render_markdown_meta_box',
            $screen,
            'normal',
            'low'
        );
    }
}

function hdfz_render_markdown_meta_box($post) {
    ?>
    <div id="hdfz-md-box">
        <div id="hdfz-md-toolbar">
            <span class="hdfz-md-info">左侧编辑 Markdown，右侧实时预览。完成后点「应用到编辑器」同步到主编辑器。</span>
            <button type="button" id="hdfz-md-apply" class="hdfz-btn hdfz-btn-primary" style="padding:6px 16px;font-size:13px;">应用到编辑器</button>
        </div>
        <div id="hdfz-md-panes">
            <div id="hdfz-md-pane-source">
                <div class="hdfz-md-pane-header">Markdown</div>
                <textarea id="hdfz-md-source" placeholder="# 标题
## 二级标题

这是 **粗体** 和 *斜体* 和 `代码`。

- 列表项 1
- 列表项 2

[链接文字](https://example.com)

> 引用文字"></textarea>
            </div>
            <div id="hdfz-md-pane-preview">
                <div class="hdfz-md-pane-header">实时预览</div>
                <div id="hdfz-md-preview"></div>
            </div>
        </div>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function ($hook) {
    global $post_type;
    $screens = array('hdfz_post', 'hdfz_changelog', 'page', 'post');
    if (!in_array($post_type, $screens, true)) {
        return;
    }
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }
    wp_enqueue_script(
        'hdfz-markdown-editor',
        HDFZ_DASHBOARD_URL . 'assets/js/markdown-editor.js',
        array('jquery'),
        '1.0.0',
        true
    );
});

// ============================================================
// 图片优化: WebP 自动转换 + 响应式图 + 压缩
// ============================================================

// 上传时自动生成 WebP 版本（质量 75，自动缩放超大图）
add_filter('wp_generate_attachment_metadata', 'hdfz_generate_webp', 10, 2);
function hdfz_generate_webp($metadata, $attachment_id) {
    $file = get_attached_file($attachment_id);
    if (!$file || !function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        return $metadata;
    }
    $mime = get_post_mime_type($attachment_id);
    if (!in_array($mime, array('image/jpeg', 'image/png'), true)) {
        return $metadata;
    }
    // 在原图目录生成 WebP
    $webp_path = preg_replace('/\.(jpe?g|png)$/i', '.webp', $file);
    if (!file_exists($webp_path) || filemtime($webp_path) < filemtime($file)) {
        $img = imagecreatefromstring(file_get_contents($file));
        if ($img) {
            // 超过 2000px 的图按比例缩小
            $w = imagesx($img);
            $h = imagesy($img);
            $max_dim = 2000;
            if ($w > $max_dim || $h > $max_dim) {
                if ($w >= $h) {
                    $new_w = $max_dim;
                    $new_h = intval($h * $max_dim / $w);
                } else {
                    $new_h = $max_dim;
                    $new_w = intval($w * $max_dim / $h);
                }
                $resized = imagecreatetruecolor($new_w, $new_h);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $new_w, $new_h, $w, $h);
                imagedestroy($img);
                $img = $resized;
            }
            imagewebp($img, $webp_path, 75);
            imagedestroy($img);
        }
    }
    return $metadata;
}

// 一键批量回填历史图片为 WebP
add_action('admin_post_hdfz_backfill_webp', function () {
    if (!current_user_can('manage_options')) {
        wp_die('无权限');
    }
    $uploads = wp_upload_dir();
    $count = 0; $saved = 0;
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads['basedir']));
    foreach ($rii as $f) {
        if ($f->isDir()) continue;
        $p = $f->getPathname();
        if (!preg_match('/\.(jpe?g|png)$/i', $p)) continue;
        $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $p);
        if (file_exists($webp) && filemtime($webp) >= filemtime($p)) continue;
        $img = @imagecreatefromstring(file_get_contents($p));
        if (!$img) continue;
        $w = imagesx($img); $h = imagesy($img);
        if ($w > 2000 || $h > 2000) {
            if ($w >= $h) { $new_w = 2000; $new_h = intval($h * 2000 / $w); }
            else { $new_h = 2000; $new_w = intval($w * 2000 / $h); }
            $r = imagecreatetruecolor($new_w, $new_h);
            imagecopyresampled($r, $img, 0, 0, 0, 0, $new_w, $new_h, $w, $h);
            imagedestroy($img);
            $img = $r;
        }
        imagewebp($img, $webp, 75);
        imagedestroy($img);
        $count++;
        $saved += filesize($p) - filesize($webp);
    }
    wp_safe_redirect(admin_url('admin.php?page=hdfz_dashboard&webp_done=' . $count . '&saved=' . $saved));
    exit;
});

// 将 .webp 文件注册为 WordPress 认可的附件类型
add_filter('mime_types', function ($mimes) {
    $mimes['webp'] = 'image/webp';
    return $mimes;
});

// 在编辑器上方增加提示: 可粘贴图片 URL
add_action('edit_form_top', function ($post) {
    $screens = array('hdfz_post', 'hdfz_changelog');
    if (!in_array($post->post_type, $screens, true)) {
        return;
    }
    echo '<div class="notice notice-info" style="background:#f0f6fc;border-left-color:#1B4F8C;">';
    echo '<p style="font-size:13px;"><strong>💡 图片提示</strong>：';
    echo '可直接粘贴图片 URL 到编辑器中（Markdown: <code>![alt](url)</code> 或 HTML: <code>&lt;img src="url"&gt;</code>）。';
    echo '上传图片请使用「图片管理」或编辑器「插入图片」按钮。</p>';
    echo '</div>';
});

// 前端: 对投稿卡片图片添加 decoding="async" + loading="lazy"（已有 loading="lazy", 补上 decoding）
add_filter('wp_get_attachment_image_attributes', function ($attr) {
    $attr['loading'] = 'lazy';
    $attr['decoding'] = 'async';
    return $attr;
}, 10, 1);

// 增大 PHP 上传限制（通过 wp-config 级别）
add_action('init', function () {
    // 这些 ini_set 可能不被所有主机支持,但本地 XAMPP 可行
    $max_upload = '128M';
    @ini_set('upload_max_filesize', $max_upload);
    @ini_set('post_max_size', $max_upload);
    @ini_set('memory_limit', '256M');
    @ini_set('max_execution_time', 300);
});

// 激活时刷新角色
register_activation_hook(__FILE__, function () {
    HDFZ_Roles::ensure_roles();
    flush_rewrite_rules();
});

// ============================================================
// 后台清理：移除杂项通知、Dashboard Widget、主题/许可消息
// ============================================================

// 移除 WordPress 更新通知（对非管理员隐藏）
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) {
        remove_action('admin_notices', 'update_nag', 3);
        remove_action('admin_notices', 'maintenance_nag', 10);
        remove_action('network_admin_notices', 'update_nag', 3);
        remove_action('network_admin_notices', 'maintenance_nag', 10);
    }
});

// 隐藏所有非必要后台通知（保留错误级）
add_action('admin_head', function () {
    echo '<style>
        /* 隐藏主题/插件相关杂项通知 */
        .notice:not(.notice-error):not(.notice-warning):not(.hdfz-notice),
        .update-nag, .welcome-panel,
        .theme-notice, .license-notice,
        .message, .updated:not(.hdfz-updated),
        .woocommerce-message, .woocommerce-info { display: none !important; }
        /* 隐藏 Dashboard 默认 Widget */
        #dashboard_right_now, #dashboard_activity,
        #dashboard_primary, #dashboard_secondary,
        #dashboard_quick_press, #dashboard_recent_comments,
        #dashboard_site_health, #dashboard_php_nag,
        #wpseo-dashboard-overview, #wp_mail_smtp_reports_widget,
        #icl_dashboard_widget, #woocommerce_dashboard_status { display: none !important; }
        /* 隐藏 Sakurairo 顶级菜单（保留校园墙后台即可） */
        #adminmenu li.menu-top:not(.toplevel_page_hdfz_dashboard):not(#menu-users):not(#menu-media):not(#menu-posts-hdfz_post):not(#menu-posts-hdfz_alumni) { display: none !important; }
        /* 隐藏页面编辑器的多余 meta box */
        #misc-publishing-actions .misc-pub-post-status,
        #misc-publishing-actions .misc-pub-visibility { display: none; }
    </style>';
});

// 移除后台页脚的 WP 版本信息
add_filter('update_footer', '__return_empty_string', 11);
add_filter('admin_footer_text', '__return_empty_string', 11);
