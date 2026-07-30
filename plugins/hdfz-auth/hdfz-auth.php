<?php
/**
 * Plugin Name: HDFZ Auth
 * Description: 校园墙第一阶段 · 注册登录（手机号 + 密码）/ 真人审核 / usermeta AES 加密 / 个人资料 / 小额验证费占位。
 * Version: 1.0.0
 * Author: 方博毅
 */

if (!defined('ABSPATH')) {
    exit;
}

// ============================================================
// 0. 配置（加密密钥）
// ============================================================
// AES 密钥：优先用 wp-config.php 里的 HDFZ_ENC_KEY 常量；未定义则用一个开发占位（上线必须改）。
function hdfz_enc_key() {
    return defined('HDFZ_ENC_KEY') ? HDFZ_ENC_KEY : 'dev_insecure_key_change_me_on_prod';
}

// ============================================================
// 1. 激活时建表（审核队列表）
// ============================================================
register_activation_hook(__FILE__, 'hdfz_auth_activate');
function hdfz_auth_activate() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();

    $queue = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}hdfz_review_queue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        target_type INT NOT NULL COMMENT '3=用户注册',
        target_id INT NOT NULL,
        status INT DEFAULT 0 COMMENT '0待审 1通过 2拒绝',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        KEY target (target_type, target_id)
    ) $charset;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($queue);

    // 已废弃：不再创建自定义 /login/ 页面，统一走标准 wp-login.php
    $old = get_page_by_path('login');
    if ($old) {
        wp_delete_post($old->ID, true);
    }
}

// ============================================================
// 2. AES 加密工具（usermeta 存手机号/姓名）
//    加 if (!function_exists(...)) 守卫，避免与 hdfz-posts 插件重复定义冲突
// ============================================================
if (!function_exists('hdfz_enc')) {
    function hdfz_enc($plain) {
        if ($plain === '' || $plain === null) {
            return '';
        }
        $key = hdfz_enc_key();
        $iv  = openssl_random_pseudo_bytes(16);
        $enc = openssl_encrypt((string) $plain, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . $enc);
    }
}
if (!function_exists('hdfz_dec')) {
    function hdfz_dec($cipher) {
        if (empty($cipher)) {
            return '';
        }
        $key  = hdfz_enc_key();
        $raw  = base64_decode($cipher);
        $iv   = substr($raw, 0, 16);
        $body = substr($raw, 16);
        $dec  = openssl_decrypt($body, 'AES-256-CBC', $key, 0, $iv);
        return $dec === false ? '' : $dec;
    }
}

// ============================================================
// 3. 速率限制（transient 计数）
// ============================================================
function hdfz_rate_limit($key, $max, $window) {
    $n = (int) get_transient($key);
    if ($n >= $max) {
        return false;
    }
    set_transient($key, $n + 1, $window);
    return true;
}

// ============================================================
// 4. 工具：校验手机号
// ============================================================
function hdfz_valid_phone($phone) {
    return (bool) preg_match('/^1[3-9]\d{9}$/', $phone);
}

// ============================================================
// 5. 接口：注册（姓名+手机号+密码 → status=0 待审，无短信验证码）
// ============================================================
add_action('wp_ajax_nopriv_hdfz_register', 'hdfz_register');
function hdfz_register() {
    check_ajax_referer('hdfz_auth', 'nonce');
    global $wpdb;
    $real_name = sanitize_text_field($_POST['real_name'] ?? '');
    $phone     = sanitize_text_field($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($real_name === '') {
        wp_send_json_error(['msg' => '请填写真实姓名'], 400);
    }
    if (!hdfz_valid_phone($phone)) {
        wp_send_json_error(['msg' => '手机号格式不正确'], 400);
    }
    if (strlen($password) < 6) {
        wp_send_json_error(['msg' => '密码至少 6 位'], 400);
    }

    if (username_exists($phone)) {
        wp_send_json_error(['msg' => '该手机号已注册，请直接登录'], 409);
    }

    // 邮箱仅作 WordPress 账号占位（手机号唯一，保证邮箱也唯一），不用于登录
    $user_email = $phone . '@hdfz.local';

    $user_id = wp_create_user($phone, $password, $user_email);
    if (is_wp_error($user_id)) {
        wp_send_json_error(['msg' => '创建用户失败：' . $user_id->get_error_message()], 500);
    }

    // 扩展字段（加密）
    update_user_meta($user_id, 'hdfz_real_name', hdfz_enc($real_name));
    update_user_meta($user_id, 'hdfz_phone', hdfz_enc($phone));
    update_user_meta($user_id, 'hdfz_status', 0);     // 0 待真人审核
    update_user_meta($user_id, 'hdfz_paid_verified', 0);

    // 入审核队列
    $wpdb->insert($wpdb->prefix . 'hdfz_review_queue',
        ['target_type' => 3, 'target_id' => $user_id, 'status' => 0],
        ['%d', '%d', '%d']);

    wp_send_json_success([
        'msg'     => '注册成功，等待管理员真人审核（审核通过后可登录）',
        'user_id' => $user_id,
        'status'  => 0,
    ], 201);
}

// ============================================================
// 6. 接口：账号密码登录（手机号 + 密码）
// ============================================================
add_action('wp_ajax_nopriv_hdfz_login_password', 'hdfz_login_password');
function hdfz_login_password() {
    check_ajax_referer('hdfz_auth', 'nonce');
    $account  = sanitize_text_field($_POST['account'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($account === '' || $password === '') {
        wp_send_json_error(['msg' => '请输入手机号和密码'], 400);
    }

    // 仅按手机号（login）查找
    $user = get_user_by('login', $account);
    if (!$user) {
        wp_send_json_error(['msg' => '账号或密码错误'], 401);
    }

    if (!wp_check_password($password, $user->user_pass, $user->ID)) {
        wp_send_json_error(['msg' => '账号或密码错误'], 401);
    }

    // 仅对普通用户做审核/封禁检查，管理员直接放行
    if (!user_can($user->ID, 'manage_options')) {
        $status = (int) get_user_meta($user->ID, 'hdfz_status', true);
        if ($status === 0) {
            wp_send_json_error(['msg' => '账号待管理员真人审核，暂无法登录'], 403);
        }
        if ($status === 2) {
            wp_send_json_error(['msg' => '账号已被封禁'], 403);
        }
    }

    wp_set_auth_cookie($user->ID, true);
    wp_send_json_success(['msg' => '登录成功', 'user' => hdfz_user_public($user)]);
}

// ============================================================
// 8. 接口：获取当前用户信息（需登录）
// ============================================================
add_action('wp_ajax_hdfz_me', 'hdfz_me');
function hdfz_me() {
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
        wp_send_json_error(['msg' => '未登录'], 401);
    }
    wp_send_json_success(['user' => hdfz_user_public($user)]);
}

// ============================================================
// 9. 接口：更新个人资料（需登录）
// ============================================================
add_action('wp_ajax_hdfz_profile', 'hdfz_profile');
function hdfz_profile() {
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
        wp_send_json_error(['msg' => '未登录'], 401);
    }
    $nickname = sanitize_text_field($_POST['nickname'] ?? '');
    $bio      = sanitize_textarea_field($_POST['bio'] ?? '');
    $birthday = sanitize_text_field($_POST['birthday'] ?? '');
    if ($nickname !== '') {
        wp_update_user(['ID' => $user->ID, 'nickname' => $nickname, 'display_name' => $nickname]);
    }
    if ($bio !== '') {
        update_user_meta($user->ID, 'description', $bio);
    }
    if ($birthday !== '') {
        update_user_meta($user->ID, 'hdfz_birthday', $birthday);
    }
    wp_send_json_success(['msg' => '资料已更新', 'user' => hdfz_user_public($user)]);
}

// ============================================================
// 10. 接口：小额验证费占位（Phase1 标记 paid_verified=1）
// ============================================================
add_action('wp_ajax_hdfz_verify_pay', 'hdfz_verify_pay');
function hdfz_verify_pay() {
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
        wp_send_json_error(['msg' => '未登录'], 401);
    }
    update_user_meta($user->ID, 'hdfz_paid_verified', 1);
    wp_send_json_success(['msg' => '验证费已确认（占位）', 'paid_verified' => 1]);
}

// ============================================================
// 11. 公共：返回脱敏后的用户公开信息
// ============================================================
function hdfz_user_public($user) {
    $status = (int) get_user_meta($user->ID, 'hdfz_status', true);
    return [
        'id'           => $user->ID,
        'nickname'     => $user->display_name,
        'avatar'       => get_avatar_url($user->ID),
        'bio'          => get_user_meta($user->ID, 'description', true),
        'birthday'     => get_user_meta($user->ID, 'hdfz_birthday', true),
        'role'         => current(array_values($user->roles)),
        'status'       => $status, // 0待审 1正常 2封禁
        'paid_verified'=> (int) get_user_meta($user->ID, 'hdfz_paid_verified', true),
    ];
}

// ============================================================
// 12. 后台：用户列表显示审核状态 + 审核动作
// ============================================================
add_filter('manage_users_columns', function ($cols) {
    $cols['hdfz_status'] = '校园墙审核';
    return $cols;
});
add_filter('manage_users_custom_column', function ($val, $col, $uid) {
    if ($col !== 'hdfz_status') {
        return $val;
    }
    $status = (int) get_user_meta($uid, 'hdfz_status', true);
    $label  = [0 => '⏳ 待审核', 1 => '✅ 正常', 2 => '⛔ 封禁'][$status] ?? '—';
    if ($status === 0 && current_user_can('edit_users')) {
        $url = wp_nonce_url(
            admin_url('admin-post.php?action=hdfz_approve_user&user_id=' . $uid),
            'hdfz_approve_' . $uid
        );
        $label .= ' <a href="' . esc_url($url) . '">通过审核</a>';
    }
    return $label;
}, 10, 3);

add_action('admin_post_hdfz_approve_user', function () {
    if (!current_user_can('edit_users')) {
        wp_die('无权限');
    }
    $uid = (int) ($_GET['user_id'] ?? 0);
    if (!$uid || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'hdfz_approve_' . $uid)) {
        wp_die('非法请求');
    }
    update_user_meta($uid, 'hdfz_status', 1);
    global $wpdb;
    $wpdb->update($wpdb->prefix . 'hdfz_review_queue',
        ['status' => 1], ['target_type' => 3, 'target_id' => $uid], ['%d'], ['%d', '%d']);
    wp_redirect(admin_url('users.php'));
    exit;
});
