<?php
/**
 * 校园墙统一后台菜单。
 */

if (!defined('ABSPATH')) {
    exit;
}

class HDFZ_Admin_Menu {

    /**
     * 注册钩子。
     */
    public static function register() {
        add_action('admin_menu', [__CLASS__, 'build_menu'], 1);
        add_action('admin_menu', [__CLASS__, 'simplify_wp_menu'], 999);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
    }

    /**
     * 创建校园墙统一后台菜单。
     */
    public static function build_menu() {
        $cap = current_user_can('manage_options') ? 'manage_options' : 'edit_others_posts';

        add_menu_page(
            '校园墙后台',
            '校园墙后台',
            $cap,
            'hdfz_dashboard',
            [__CLASS__, 'render_dashboard'],
            'dashicons-admin-site-alt3',
            2
        );

        $walls = hdfz_wall_groups();
        foreach ($walls as $slug => $name) {
            // 校友墙单独走 hdfz_alumni CPT；其他墙走 hdfz_post + 分类法
            $render_type = ($slug === 'alumni') ? 'hdfz_alumni' : $slug;
            add_submenu_page(
                'hdfz_dashboard',
                $name,
                $name,
                $cap,
                'hdfz_wall_' . $slug,
                function () use ($render_type, $name) {
                    HDFZ_Wall_Table::render($render_type, $name);
                }
            );
        }

        add_submenu_page(
            'hdfz_dashboard',
            '投票管理',
            '投票管理',
            $cap,
            'hdfz_wall_vote',
            function () {
                HDFZ_Wall_Table::render('hdfz_vote', '投票');
            }
        );

        add_submenu_page(
            'hdfz_dashboard',
            '回收站',
            '回收站',
            $cap,
            'hdfz_trash',
            [__CLASS__, 'render_trash']
        );

        add_submenu_page(
            'hdfz_dashboard',
            '图片管理',
            '图片管理',
            'upload_files',
            'upload.php',
            ''
        );

        add_submenu_page(
            'hdfz_dashboard',
            '版本更新',
            '版本更新',
            $cap,
            'edit.php?post_type=hdfz_changelog',
            ''
        );
    }

    /**
     * 简化 WordPress 原生菜单。
     */
    public static function simplify_wp_menu() {
        // 隐藏对运营不重要的原生菜单
        $hide = array(
            'index.php',            // 仪表盘
            'edit.php',             // 文章
            'edit-comments.php',    // 评论
            'themes.php',           // 外观
            'tools.php',            // 工具
            'options-general.php',  // 设置
            'link-manager.php',     // 链接
        );

        foreach ($hide as $slug) {
            remove_menu_page($slug);
        }

        // 隐藏 CPT 自动生成的原生日志菜单（由统一后台接管）
        remove_menu_page('edit.php?post_type=hdfz_post');
        remove_menu_page('edit.php?post_type=hdfz_vote');
        remove_menu_page('edit.php?post_type=hdfz_alumni');

        // 隐藏 Sakurairo 主题设置
        remove_menu_page('iro_options');

        // 用户菜单：超级管理员可见，内容审核员不可见
        if (!current_user_can('manage_options')) {
            remove_menu_page('users.php');
        }
    }

    /**
     * 加载后台样式。
     */
    public static function enqueue_assets($hook) {
        if (strpos($hook, 'hdfz_') === false) {
            return;
        }
        wp_enqueue_style('hdfz-dashboard', HDFZ_DASHBOARD_URL . 'assets/dashboard.css', [], '1.0.0');
    }

    /**
     * 渲染后台首页。
     */
    public static function render_dashboard() {
        ?>
        <div class="wrap hdfz-dashboard">
            <h1>校园墙后台</h1>
            <p>欢迎，<?php echo esc_html(wp_get_current_user()->display_name); ?>。</p>
            <div class="hdfz-dashboard-cards">
                <?php foreach (hdfz_wall_groups() as $slug => $name) : ?>
                    <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('admin.php?page=hdfz_wall_' . $slug)); ?>">
                        <h3><?php echo esc_html($name); ?></h3>
                        <p>管理该墙下的所有投稿</p>
                    </a>
                <?php endforeach; ?>
                <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('admin.php?page=hdfz_wall_vote')); ?>">
                    <h3>投票管理</h3>
                    <p>发起 / 编辑 / 下架投票</p>
                </a>
                <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('admin.php?page=hdfz_trash')); ?>">
                    <h3>回收站</h3>
                    <p>查看已下撤或已删除的内容</p>
                </a>
                <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('upload.php')); ?>">
                    <h3>图片管理</h3>
                    <p>上传 / 管理 / 复用图片</p>
                </a>
                <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('edit.php?post_type=hdfz_changelog')); ?>">
                    <h3>版本更新</h3>
                    <p>新建 / 编辑 / 删除版本记录</p>
                </a>
                <?php if (current_user_can('activate_plugins')) : ?>
                <a class="hdfz-dashboard-card" href="<?php echo esc_url(admin_url('plugins.php')); ?>" style="border-left: 3px solid #2271b1;">
                    <h3>插件管理</h3>
                    <p>启用 / 停用 / 管理 WordPress 插件</p>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * 渲染回收站。
     */
    public static function render_trash() {
        HDFZ_Wall_Table::render_trash();
    }
}
