<?php
/**
 * Plugin Name: HDFZ Changelog
 * Description: 校园墙版本更新页（/changelog）。每个版本更新是一篇 CPT 帖子,可用标准 WordPress 编辑器撰写。
 * Version: 3.0.0
 * Author: 方博毅
 */

if (!defined('ABSPATH')) {
    exit;
}

// 注册 hdfz_changelog CPT
add_action('init', 'hdfz_changelog_register');
function hdfz_changelog_register() {
    register_post_type('hdfz_changelog', array(
        'labels' => array(
            'name'          => '版本更新',
            'singular_name' => '版本更新',
            'add_new'       => '发布新版本',
            'add_new_item'  => '发布新版本',
            'edit_item'     => '编辑版本',
            'all_items'     => '所有版本',
            'menu_name'     => '版本更新',
        ),
        'public'       => true,
        'has_archive'  => false,
        'show_in_rest' => true,
        'supports'     => array('title', 'editor', 'author', 'excerpt'),
        'menu_position' => 6,
        'menu_icon'    => 'dashicons-megaphone',
        'rewrite'      => array('slug' => 'changelog-entry'),
    ));
}

// 激活时创建版本更新页（套用子主题 page-changelog.php 模板）
register_activation_hook(__FILE__, function () {
    if (!get_page_by_path('changelog')) {
        $id = wp_insert_post(array(
            'post_title'   => '版本更新',
            'post_name'    => 'changelog',
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ));
        if ($id) {
            update_post_meta($id, '_wp_page_template', 'page-changelog.php');
        }
    }
});

// 清理旧版选项存储（升级时执行一次）
add_action('admin_init', function () {
    if (get_option('hdfz_changelog_data_migrated') === '1') {
        return;
    }
    // 迁移旧版 option 数据为 CPT 帖子
    $old = get_option('hdfz_changelog_data', null);
    if ($old && !empty($old['phases'])) {
        foreach ($old['phases'] as $key => $phase) {
            $existing = get_posts(array(
                'post_type'      => 'hdfz_changelog',
                'title'          => $key,
                'posts_per_page' => 1,
                'post_status'    => 'any',
            ));
            if (!empty($existing)) continue;

            $items_text = '';
            if (!empty($phase['items']) && is_array($phase['items'])) {
                $items_text = "<ul>\n";
                foreach ($phase['items'] as $it) {
                    $items_text .= '<li>' . esc_html($it) . "</li>\n";
                }
                $items_text .= '</ul>';
            }
            $status_label = array(
                'done'  => '✅ 已完成',
                'doing' => '🔵 进行中',
                'todo'  => '⏳ 规划中',
            );
            $sl = isset($status_label[$phase['status']]) ? $status_label[$phase['status']] : '';
            wp_insert_post(array(
                'post_title'   => $key . ' · ' . $phase['title'],
                'post_content' => $sl . "\n\n" . $items_text,
                'post_excerpt' => $key,
                'post_status'  => 'publish',
                'post_type'    => 'hdfz_changelog',
            ));
        }
    }
    update_option('hdfz_changelog_data_migrated', '1');
});

// 隐藏原生 CPT 菜单（统一从校园墙后台管理）
add_action('admin_menu', function () {
    remove_menu_page('edit.php?post_type=hdfz_changelog');
}, 999);
