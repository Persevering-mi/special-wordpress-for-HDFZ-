<?php
/**
 * 校园墙角色权限：仅保留超级管理员 + 内容审核员
 */

if (!defined('ABSPATH')) {
    exit;
}

class HDFZ_Roles {

    /**
     * 注册钩子。
     */
    public static function register() {
        add_action('init', [__CLASS__, 'ensure_roles']);
        add_action('admin_init', [__CLASS__, 'restrict_admin_access']);
        add_filter('editable_roles', [__CLASS__, 'filter_editable_roles']);
        add_action('admin_head', [__CLASS__, 'hide_no_role_option']);
    }

    /**
     * 创建/更新自定义角色，并清理 WordPress 默认角色。
     */
    public static function ensure_roles() {
        // 1. 确保目标角色存在
        self::add_super_admin_role();
        self::add_moderator_role();

        // 2. 把现有 administrator 用户迁移到超级管理员
        self::migrate_admins_to_super_admin();

        // 3. 删除不需要的默认角色
        self::remove_default_roles();
    }

    /**
     * 超级管理员：与 administrator 权限完全一致，用于校园墙运营总管理。
     */
    private static function add_super_admin_role() {
        $admin = get_role('administrator');
        $caps  = $admin ? $admin->capabilities : array();

        // 额外补充可能缺失的自定义能力
        $caps['hdfz_manage_all'] = true;

        add_role('hdfz_super_admin', '超级管理员', $caps);
    }

    /**
     * 内容审核员：仅管理内容，不能改设置/主题/插件/用户权限。
     */
    private static function add_moderator_role() {
        add_role(
            'hdfz_moderator',
            '内容审核员',
            array(
                'read'                    => true,
                'edit_posts'              => true,
                'edit_others_posts'       => true,
                'publish_posts'           => true,
                'delete_posts'            => true,
                'delete_others_posts'     => true,
                'delete_published_posts'  => true,
                'edit_published_posts'    => true,
                'manage_categories'       => true,
                'upload_files'            => true,
                'moderate_comments'       => false,
                // 自定义能力
                'hdfz_moderate_content'   => true,
            )
        );
    }

    /**
     * 将所有 administrator 角色迁移为 hdfz_super_admin。
     */
    private static function migrate_admins_to_super_admin() {
        $users = get_users(array(
            'role'    => 'administrator',
            'fields'  => 'ID',
            'number'  => -1,
        ));
        foreach ($users as $user_id) {
            wp_update_user(array(
                'ID'   => $user_id,
                'role' => 'hdfz_super_admin',
            ));
        }
    }

    /**
     * 删除 WordPress 默认冗余角色。
     * 注意：保留 administrator 角色不删除——万一迁移中途失败或插件重启，
     * 原 administrator 用户仍保留角色，不会锁死。
     */
    private static function remove_default_roles() {
        $remove = array('subscriber', 'contributor', 'author', 'editor');
        foreach ($remove as $role) {
            remove_role($role);
        }
    }

    /**
     * 限制内容审核员不能访问高级后台页面。
     */
    public static function restrict_admin_access() {
        if (!is_user_logged_in()) {
            return;
        }
        if (current_user_can('manage_options')) {
            return;
        }

        $blocked = array(
            'themes.php',
            'plugins.php',
            'users.php',
            'tools.php',
            'options-general.php',
            'customize.php',
            'nav-menus.php',
            'widgets.php',
        );
        global $pagenow;
        if (in_array($pagenow, $blocked, true)) {
            wp_safe_redirect(admin_url('admin.php?page=hdfz_dashboard'));
            exit;
        }
    }

    /**
     * 从角色下拉列表中移除「无角色」选项。
     */
    public static function filter_editable_roles($roles) {
        if (isset($roles[''])) {
            unset($roles['']);
        }
        return $roles;
    }

    /**
     * 用 JS 从用户编辑页的角色下拉中移除「无角色」
     */
    public static function hide_no_role_option() {
        global $pagenow;
        if (!in_array($pagenow, array('user-edit.php', 'user-new.php'), true)) {
            return;
        }
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var sel = document.querySelector('select[name="role"]');
            if (!sel) sel = document.querySelector('select[name="role[]"]');
            if (sel) {
                [].forEach.call(sel.options, function (opt) {
                    if (opt.value === '' && (opt.text.indexOf('无角色') !== -1 || opt.text.indexOf('No role') !== -1)) {
                        opt.remove();
                    }
                });
            }
        });
        </script>
        <?php
    }
}
