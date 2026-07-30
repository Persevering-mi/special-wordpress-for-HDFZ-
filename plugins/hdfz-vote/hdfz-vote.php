<?php
/**
 * Plugin Name: HDFZ Vote
 * Description: 校园墙轻量级投票（hdfz_vote CPT + 自定义表 wp_hdfz_vote_records）。支持单选/多选、截止时间、结果统计、可嵌入稿件正文（shortcode）。第一阶段独立实现，不依赖在线编辑器。
 * Version: 1.0.0
 * Author: 方博毅（接管李恩旭分工）
 */

if (!defined('ABSPATH')) {
    exit;
}

// ============================================================
// 1. 激活：建票数表 + 建投票列表页（套 page-votes.php 模板）
// ============================================================
register_activation_hook(__FILE__, 'hdfz_vote_activate');
function hdfz_vote_activate() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    $t = $wpdb->prefix . 'hdfz_vote_records';
    $sql = "CREATE TABLE $t (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        vote_id     BIGINT UNSIGNED NOT NULL,
        option_idx  INT NOT NULL,
        voter_id    BIGINT UNSIGNED NOT NULL,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_vote_voter_option (vote_id, voter_id, option_idx)
    ) $charset;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    if (!get_page_by_path('votes')) {
        wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_name'    => 'votes',
            'post_title'   => '投票',
            'page_template' => 'page-votes.php',
        ));
    }
    flush_rewrite_rules();
}

// ============================================================
// 2. 注册 hdfz_vote CPT（公开 + REST）
// ============================================================
add_action('init', 'hdfz_vote_register');
function hdfz_vote_register() {
    register_post_type('hdfz_vote', array(
        'labels' => array(
            'name'          => '投票',
            'singular_name' => '投票',
            'add_new'       => '发起投票',
            'edit_item'     => '编辑投票',
            'all_items'     => '所有投票',
            'menu_name'     => '校园墙投票',
        ),
        'public'        => true,
        'has_archive'   => true,
        'show_in_rest'  => true,
        'supports'      => array('title', 'editor'),
        'menu_position' => 6,
        'menu_icon'     => 'dashicons-chart-bar',
    ));
}

// ============================================================
// 3. 后台 meta box（运营可手动创建/编辑投票）
// ============================================================
add_action('add_meta_boxes', 'hdfz_vote_meta_box');
function hdfz_vote_meta_box() {
    add_meta_box('hdfz_vote_meta', '投票设置', 'hdfz_vote_meta_cb', 'hdfz_vote', 'side');
}
function hdfz_vote_meta_cb($post) {
    wp_nonce_field('hdfz_vote_meta', 'hdfz_vote_meta_nonce');
    $options   = json_decode(get_post_meta($post->ID, 'hdfz_vote_options', true), true) ?: array();
    $type      = get_post_meta($post->ID, 'hdfz_vote_type', true) ?: 'single';
    $max_select = (int) get_post_meta($post->ID, 'hdfz_vote_max_select', true);
    $deadline  = get_post_meta($post->ID, 'hdfz_vote_deadline', true);
    echo '<p><label>类型<br><select name="hdfz_vote_type" style="width:100%">'
        . '<option value="single"' . ($type === 'single' ? ' selected' : '') . '>单选</option>'
        . '<option value="multi"'  . ($type === 'multi'  ? ' selected' : '') . '>多选</option>'
        . '</select></label></p>';
    echo '<p><label>最多可选（多选时，0=全部选项）<br>'
        . '<input type="number" name="hdfz_vote_max_select" value="' . $max_select . '" min="0" class="widefat"></label></p>';
    echo '<p><label>截止时间（留空默认发布后 7 天）<br>'
        . '<input type="datetime-local" name="hdfz_vote_deadline" value="' . ($deadline ? str_replace(' ', 'T', $deadline) : '') . '" class="widefat"></label></p>';
    echo '<p><label>选项（每行一个，2-6 个）<br>'
        . '<textarea name="hdfz_vote_options" class="widefat" rows="6">' . esc_textarea(implode("\n", $options)) . '</textarea></label></p>';
}

add_action('save_post_hdfz_vote', 'hdfz_vote_save_meta');
function hdfz_vote_save_meta($id) {
    if (!isset($_POST['hdfz_vote_meta_nonce']) || !wp_verify_nonce($_POST['hdfz_vote_meta_nonce'], 'hdfz_vote_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    $opts = array_values(array_filter(array_map('trim', explode("\n", $_POST['hdfz_vote_options'] ?? '')), function ($o) {
        return $o !== '';
    }));
    update_post_meta($id, 'hdfz_vote_options', json_encode($opts, JSON_UNESCAPED_UNICODE));
    update_post_meta($id, 'hdfz_vote_type', in_array($_POST['hdfz_vote_type'] ?? 'single', array('single', 'multi')) ? $_POST['hdfz_vote_type'] : 'single');
    update_post_meta($id, 'hdfz_vote_max_select', (int) ($_POST['hdfz_vote_max_select'] ?? 0));
    $dl = sanitize_text_field($_POST['hdfz_vote_deadline'] ?? '');
    update_post_meta($id, 'hdfz_vote_deadline', $dl ? str_replace('T', ' ', $dl) : '');
}

// ============================================================
// 4. 结果数据聚合（供接口与 shortcode 复用）
// ============================================================
function hdfz_vote_result_data($vote_id, $user_id = 0) {
    global $wpdb;
    $options  = json_decode(get_post_meta($vote_id, 'hdfz_vote_options', true), true) ?: array();
    $type     = get_post_meta($vote_id, 'hdfz_vote_type', true) ?: 'single';
    $deadline = get_post_meta($vote_id, 'hdfz_vote_deadline', true);
    $t        = $wpdb->prefix . 'hdfz_vote_records';

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT option_idx, COUNT(*) c FROM $t WHERE vote_id=%d GROUP BY option_idx", $vote_id
    ), ARRAY_A);
    $counts = array_fill(0, count($options), 0);
    foreach ($rows as $r) {
        $idx = (int) $r['option_idx'];
        if ($idx >= 0 && $idx < count($options)) {
            $counts[$idx] = (int) $r['c'];
        }
    }
    $voter_count = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT voter_id) FROM $t WHERE vote_id=%d", $vote_id));
    $total = ($type === 'single') ? array_sum($counts) : $voter_count;

    $percent = array();
    foreach ($counts as $c) {
        $percent[] = $total > 0 ? round($c / $total * 100, 1) : 0;
    }
    $user_voted = array();
    if ($user_id) {
        $uv = $wpdb->get_col($wpdb->prepare(
            "SELECT option_idx FROM $t WHERE vote_id=%d AND voter_id=%d", $vote_id, $user_id));
        $user_voted = array_map('intval', $uv);
    }
    $is_ended = $deadline ? (current_time('mysql') > $deadline) : false;

    return array(
        'options'      => $options,
        'counts'       => $counts,
        'percent'      => $percent,
        'total_voters' => $voter_count,
        'type'         => $type,
        'deadline'     => $deadline,
        'is_ended'     => $is_ended,
        'user_voted'   => $user_voted,
    );
}

// ============================================================
// 5. 接口：发起投票（仅运营/管理员在后端创建）
// ============================================================
add_action('wp_ajax_hdfz_create_vote', 'hdfz_create_vote_ajax');
function hdfz_create_vote_ajax() {
    $user = wp_get_current_user();
    if (!$user->exists()) {
        wp_send_json_error(array('msg' => '请先登录'), 401);
    }
    // 只允许具有编辑权限的用户（管理员/编辑/作者）发起投票
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('msg' => '无权限发起投票'), 403);
    }
    check_ajax_referer('hdfz_auth', 'nonce');

    $title = sanitize_text_field($_POST['title'] ?? '');
    $desc  = sanitize_textarea_field($_POST['desc'] ?? '');
    $options_raw = $_POST['options'] ?? array();
    if (is_string($options_raw)) {
        $options_raw = json_decode($options_raw, true) ?: array();
    }
    $options = array_values(array_filter(array_map('trim', array_map('strval', (array) $options_raw)), function ($o) {
        return $o !== '';
    }));
    $type      = in_array($_POST['type'] ?? 'single', array('single', 'multi')) ? ($_POST['type'] ?? 'single') : 'single';
    $max_select = (int) ($_POST['max_select'] ?? 0);
    $deadline  = sanitize_text_field($_POST['deadline'] ?? '');

    if (empty($title)) {
        wp_send_json_error(array('msg' => '标题不能为空'), 400);
    }
    if (count($options) < 2 || count($options) > 6) {
        wp_send_json_error(array('msg' => '选项需 2-6 个'), 400);
    }
    if (empty($deadline)) {
        $deadline = date('Y-m-d H:i:s', current_time('timestamp') + 7 * 86400);
    }
    if ($type === 'multi' && $max_select < 1) {
        $max_select = count($options);
    }
    // 违禁词初筛（依赖李恩旭 hdfz-wordfilter，未实现则跳过）
    if (function_exists('hdfz_filter_words')) {
        $hit = hdfz_filter_words($title . ' ' . implode(' ', $options));
        if (!empty($hit)) {
            wp_send_json_error(array('msg' => '包含违规词：' . implode('、', array_slice($hit, 0, 5))), 422);
        }
    }

    $pid = wp_insert_post(array(
        'post_type'   => 'hdfz_vote',
        'post_status' => 'publish',
        'post_title'  => $title,
        'post_content' => $desc,
    ));
    if (is_wp_error($pid)) {
        wp_send_json_error(array('msg' => $pid->get_error_message()), 500);
    }
    update_post_meta($pid, 'hdfz_vote_options', json_encode($options, JSON_UNESCAPED_UNICODE));
    update_post_meta($pid, 'hdfz_vote_type', $type);
    update_post_meta($pid, 'hdfz_vote_max_select', $max_select);
    update_post_meta($pid, 'hdfz_vote_deadline', $deadline);

    wp_send_json_success(array('msg' => '创建成功', 'vote_id' => $pid));
}

// ============================================================
// 6. 接口：参与投票（需登录）
// ============================================================
add_action('wp_ajax_hdfz_cast_vote', 'hdfz_cast_vote_ajax');
function hdfz_cast_vote_ajax() {
    global $wpdb;
    $user = wp_get_current_user();
    if (!$user->exists()) {
        wp_send_json_error(array('msg' => '请先登录'), 401);
    }
    check_ajax_referer('hdfz_auth', 'nonce');

    $vote_id = (int) ($_POST['vote_id'] ?? 0);
    $vote    = get_post($vote_id);
    if (!$vote || $vote->post_type !== 'hdfz_vote') {
        wp_send_json_error(array('msg' => '投票不存在'), 404);
    }
    $type      = get_post_meta($vote_id, 'hdfz_vote_type', true) ?: 'single';
    $max_select = (int) get_post_meta($vote_id, 'hdfz_vote_max_select', true);
    $deadline  = get_post_meta($vote_id, 'hdfz_vote_deadline', true);
    $options   = json_decode(get_post_meta($vote_id, 'hdfz_vote_options', true), true) ?: array();
    $opts_count = count($options);

    if ($deadline && current_time('mysql') > $deadline) {
        wp_send_json_error(array('msg' => '投票已截止'), 403);
    }

    $sel = array_map('intval', (array) ($_POST['option_idx'] ?? array()));
    $sel = array_values(array_unique($sel));
    foreach ($sel as $i) {
        if ($i < 0 || $i >= $opts_count) {
            wp_send_json_error(array('msg' => '选项无效'), 400);
        }
    }

    $t = $wpdb->prefix . 'hdfz_vote_records';
    $already = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $t WHERE vote_id=%d AND voter_id=%d", $vote_id, $user->ID));

    if ($type === 'single') {
        if (count($sel) !== 1) {
            wp_send_json_error(array('msg' => '单选投票只能选 1 项'), 400);
        }
        if ($already > 0) {
            wp_send_json_error(array('msg' => '您已投过票'), 409);
        }
    } else {
        if (empty($max_select)) {
            $max_select = $opts_count;
        }
        if (count($sel) > $max_select) {
            wp_send_json_error(array('msg' => "最多选 {$max_select} 项"), 400);
        }
        if ($already + count($sel) > $max_select) {
            wp_send_json_error(array('msg' => "最多选 {$max_select} 项（您已投 {$already} 项）"), 409);
        }
    }

    // INSERT IGNORE：UNIQUE(vote_id,voter_id,option_idx) 防止同选项重复插入
    foreach ($sel as $i) {
        $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO $t (vote_id, option_idx, voter_id, created_at) VALUES (%d, %d, %d, %s)",
            $vote_id, $i, $user->ID, current_time('mysql')
        ));
    }

    wp_send_json_success(array_merge(
        array('msg' => '投票成功'),
        hdfz_vote_result_data($vote_id, $user->ID)
    ));
}

// ============================================================
// 7. 接口：查看结果（需登录，含截止前趋势/截止后最终）
// ============================================================
add_action('wp_ajax_hdfz_vote_result', 'hdfz_vote_result_ajax');
function hdfz_vote_result_ajax() {
    $user = wp_get_current_user();
    if (!$user->exists()) {
        wp_send_json_error(array('msg' => '请先登录'), 401);
    }
    check_ajax_referer('hdfz_auth', 'nonce');
    $vote_id = (int) ($_POST['vote_id'] ?? 0);
    if (!get_post($vote_id) || get_post_type($vote_id) !== 'hdfz_vote') {
        wp_send_json_error(array('msg' => '投票不存在'), 404);
    }
    wp_send_json_success(hdfz_vote_result_data($vote_id, $user->ID));
}

// ============================================================
// 8. 接口：投票列表（公开，无需登录）
// ============================================================
add_action('wp_ajax_nopriv_hdfz_list_votes', 'hdfz_list_votes_ajax');
add_action('wp_ajax_hdfz_list_votes', 'hdfz_list_votes_ajax');
function hdfz_list_votes_ajax() {
    global $wpdb;
    $status = $_GET['status'] ?? 'all';   // active | ended | all
    $sort   = $_GET['sort']   ?? 'latest'; // latest | hot | ending
    $posts  = get_posts(array(
        'post_type'      => 'hdfz_vote',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ));
    $now = current_time('mysql');
    $t   = $wpdb->prefix . 'hdfz_vote_records';
    $out = array();
    foreach ($posts as $p) {
        $deadline = get_post_meta($p->ID, 'hdfz_vote_deadline', true);
        $is_ended = $deadline && $now > $deadline;
        if ($status === 'active' && $is_ended) continue;
        if ($status === 'ended' && !$is_ended) continue;
        $voter_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT voter_id) FROM $t WHERE vote_id=%d", $p->ID));
        $out[] = array(
            'id'           => $p->ID,
            'title'        => $p->post_title,
            'type'         => get_post_meta($p->ID, 'hdfz_vote_type', true) ?: 'single',
            'deadline'     => $deadline,
            'is_ended'     => $is_ended,
            'total_voters' => $voter_count,
            'options_count' => count(json_decode(get_post_meta($p->ID, 'hdfz_vote_options', true), true) ?: array()),
        );
    }
    if ($sort === 'hot') {
        usort($out, function ($a, $b) { return $b['total_voters'] - $a['total_voters']; });
    } elseif ($sort === 'ending') {
        usort($out, function ($a, $b) {
            return ($a['deadline'] ?: '9999') <=> ($b['deadline'] ?: '9999');
        });
    } else {
        usort($out, function ($a, $b) { return $b['id'] - $a['id']; });
    }
    wp_send_json_success(array('votes' => $out));
}

// ============================================================
// 9. shortcode：嵌入稿件正文 [hdfz_vote id=123]
// ============================================================
add_shortcode('hdfz_vote', 'hdfz_vote_shortcode_page');
function hdfz_vote_shortcode_page($atts) {
    $id = (int) ($atts['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'hdfz_vote') {
        return '<p style="color:#c00">投票不存在或已删除</p>';
    }
    return '<div class="hdfz-vote" data-vote-id="' . $id . '">'
        . '<div class="hdfz-vote-body"><p style="color:#888">投票加载中…</p></div>'
        . '</div>';
}

// ============================================================
// 10. 前端资源：统一交互 JS（列表页 + shortcode 共用）
// ============================================================
add_action('wp_enqueue_scripts', 'hdfz_vote_enqueue');
function hdfz_vote_enqueue() {
    wp_enqueue_script(
        'hdfz-vote',
        plugins_url('assets/hdfz-vote.js', __FILE__),
        array('jquery'),
        '1.0.0',
        true
    );
    wp_localize_script('hdfz-vote', 'hdfzVote', array(
        'ajax'  => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('hdfz_auth'),
    ));
}
