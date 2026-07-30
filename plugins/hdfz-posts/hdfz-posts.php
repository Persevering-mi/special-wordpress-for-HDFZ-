<?php
/**
 * Plugin Name: HDFZ Posts
 * Description: 校园墙稿件（hdfz_post CPT，运营后台手动发布）+ 自定义分类 + 评论（实名/匿名，挂违禁词钩子）。第一阶段稿件由运营手动发，用户可在稿件下评论。
 * Version: 1.0.0
 * Author: 方博毅
 */

if (!defined('ABSPATH')) {
    exit;
}

// ============================================================
// 0. 加密工具（与 hdfz-auth 共用，守卫避免重复定义）
// ============================================================
if (!function_exists('hdfz_enc')) {
    function hdfz_enc_key_p() {
        return defined('HDFZ_ENC_KEY') ? HDFZ_ENC_KEY : 'dev_insecure_key_change_me_on_prod';
    }
    function hdfz_enc($plain) {
        if ($plain === '' || $plain === null) {
            return '';
        }
        $iv  = openssl_random_pseudo_bytes(16);
        $enc = openssl_encrypt((string) $plain, 'AES-256-CBC', hdfz_enc_key_p(), 0, $iv);
        return base64_encode($iv . $enc);
    }
    function hdfz_dec($cipher) {
        if (empty($cipher)) {
            return '';
        }
        $raw  = base64_decode($cipher);
        $iv   = substr($raw, 0, 16);
        $body = substr($raw, 16);
        $dec  = openssl_decrypt($body, 'AES-256-CBC', hdfz_enc_key_p(), 0, $iv);
        return $dec === false ? '' : $dec;
    }
}

// 墙的固定分类（对应侧栏入口）
function hdfz_wall_groups() {
    return [
        'general'      => '综合投稿',
        'literature'   => '海附文坛',
        'lost-found'   => '鹭兰墙 · 失物招领',
        'club'         => '社团展示',
        'alumni'       => '立里墙 · 校友墙',
    ];
}

// 内容标签映射（对应技术方案 §4.2 category 1-8）
function hdfz_categories() {
    return [
        1 => '失物', 2 => '二手', 3 => '活动', 4 => '通知',
        5 => '新闻', 6 => '发言', 7 => '求助', 8 => '其他',
    ];
}

// ============================================================
// 1. 注册 hdfz_post CPT + hdfz_wall 分类法（运营后台手动发布；公开已发布稿件；启用 REST）
// ============================================================
add_action('init', 'hdfz_posts_register');
function hdfz_posts_register() {
    register_post_type('hdfz_post', array(
        'labels' => array(
            'name'          => '稿件',
            'singular_name' => '稿件',
            'add_new'       => '发新稿件',
            'edit_item'     => '编辑稿件',
            'all_items'     => '所有稿件',
            'menu_name'     => '校园墙稿件',
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'supports'     => array('title', 'editor', 'thumbnail', 'author'),
        'menu_position' => 5,
        'menu_icon'    => 'dashicons-megaphone',
        'taxonomies'   => array('hdfz_wall'),
        'rewrite'      => array('slug' => 'post'),
    ));

    register_taxonomy('hdfz_wall', array('hdfz_post'), array(
        'labels' => array(
            'name'          => '墙',
            'singular_name' => '墙',
            'search_items'  => '搜索墙',
            'all_items'     => '所有墙',
            'edit_item'     => '编辑墙',
            'add_new_item'  => '添加墙',
            'menu_name'     => '墙分类',
        ),
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => array('slug' => 'wall'),
    ));
}

// 确保四个固定墙分类存在（一次性初始化）
add_action('init', 'hdfz_ensure_wall_terms', 20);
function hdfz_ensure_wall_terms() {
    if (get_option('hdfz_wall_terms_initialized')) {
        return;
    }
    foreach (hdfz_wall_groups() as $slug => $name) {
        if (!term_exists($slug, 'hdfz_wall')) {
            wp_insert_term($name, 'hdfz_wall', array('slug' => $slug));
        }
    }
    update_option('hdfz_wall_terms_initialized', 1);
}

// 归档页按 ?wall= 筛选（前端墙分类 chip）
add_action('pre_get_posts', 'hdfz_posts_filter_cat');
function hdfz_posts_filter_cat($q) {
    if (is_admin() || !$q->is_main_query()) {
        return;
    }
    if (!$q->is_post_type_archive('hdfz_post')) {
        return;
    }
    if (!empty($_GET['wall'])) {
        $q->set('tax_query', array(array(
            'taxonomy' => 'hdfz_wall',
            'field'    => 'slug',
            'terms'    => sanitize_text_field($_GET['wall']),
        )));
    }
}

// ============================================================
// 2. 稿件属性 meta box（运营后台：选墙/内容标签/投稿人信息）
// ============================================================
add_action('add_meta_boxes', 'hdfz_posts_meta_box');
function hdfz_posts_meta_box() {
    add_meta_box('hdfz_post_meta', '稿件属性', 'hdfz_posts_meta_box_cb', 'hdfz_post', 'side');
    // 增加投稿人信息专用 meta box（更醒目，放在编辑器下方）
    add_meta_box('hdfz_post_author', '投稿人信息', 'hdfz_posts_author_box_cb', 'hdfz_post', 'normal', 'high');
}
function hdfz_posts_meta_box_cb($post) {
    wp_nonce_field('hdfz_post_meta', 'hdfz_post_meta_nonce');

    // 所属墙
    $wall_terms = get_the_terms($post->ID, 'hdfz_wall');
    $current_wall = (!empty($wall_terms) && !is_wp_error($wall_terms)) ? $wall_terms[0]->slug : '';
    if (!$current_wall && !empty($_GET['wall'])) {
        $current_wall = sanitize_text_field($_GET['wall']);
    }

    // 内容标签
    $cat = (int) get_post_meta($post->ID, 'hdfz_category', true);

    echo '<p><label><strong>所属墙</strong><br><select name="hdfz_wall" style="width:100%">';
    echo '<option value="">-- 请选择 --</option>';
    foreach (hdfz_wall_groups() as $slug => $name) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($current_wall, $slug, false) . '>' . esc_html($name) . '</option>';
    }
    echo '</select></label></p>';

    echo '<p><label><strong>内容标签</strong><br><select name="hdfz_category" style="width:100%">';
    echo '<option value="0">-- 请选择 --</option>';
    foreach (hdfz_categories() as $k => $v) {
        echo '<option value="' . $k . '"' . ($cat === $k ? ' selected' : '') . '>' . $v . '</option>';
    }
    echo '</select></label></p>';

    // 置顶
    $sticky = (int) get_post_meta($post->ID, 'hdfz_sticky', true);
    echo '<p><label><input type="checkbox" name="hdfz_sticky" value="1"' . checked($sticky, 1, false) . '> <strong>置顶</strong></label></p>';
}

// 投稿人信息专用 meta box（高亮显示在编辑器下方）
function hdfz_posts_author_box_cb($post) {
    $author_name   = get_post_meta($post->ID, 'hdfz_author_name', true);
    $author_avatar = get_post_meta($post->ID, 'hdfz_author_avatar', true);
    $contact       = hdfz_dec(get_post_meta($post->ID, 'hdfz_contact_info', true));
    wp_enqueue_media();
    ?>
    <div style="background:#f0f6fc;padding:16px;border-radius:8px;border:1px solid #c8dbe8;">
        <table class="form-table" style="margin:0;">
            <tr>
                <th style="width:100px;padding:8px 10px 8px 0;"><label for="hdfz_author_name">投稿人姓名</label></th>
                <td style="padding:8px 0;"><input type="text" id="hdfz_author_name" name="hdfz_author_name" value="<?php echo esc_attr($author_name); ?>" class="regular-text" placeholder="如：高一(1)班 张三" style="width:100%;max-width:400px;"></td>
            </tr>
            <tr>
                <th style="width:100px;padding:8px 10px 8px 0;"><label for="hdfz_author_avatar">投稿人头像 URL</label></th>
                <td style="padding:8px 0;">
                    <div style="display:flex;gap:6px;align-items:center;">
                        <input type="text" id="hdfz_author_avatar" name="hdfz_author_avatar" value="<?php echo esc_attr($author_avatar); ?>" class="regular-text" placeholder="留空使用默认头像" style="flex:1;max-width:380px;">
                        <button type="button" id="hdfz-avatar-pick" class="button" style="flex:0 0 auto;">选择/上传</button>
                    </div>
                    <?php if ($author_avatar) : ?>
                        <br><img src="<?php echo esc_url($author_avatar); ?>" id="hdfz-avatar-preview" style="width:40px;height:40px;border-radius:50%;margin-top:6px;object-fit:cover;">
                    <?php else : ?>
                        <br><img src="" id="hdfz-avatar-preview" style="width:40px;height:40px;border-radius:50%;margin-top:6px;object-fit:cover;display:none;">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th style="width:100px;padding:8px 10px 8px 0;"><label for="hdfz_contact_info">联系方式</label></th>
                <td style="padding:8px 0;"><input type="text" id="hdfz_contact_info" name="hdfz_contact_info" value="<?php echo esc_attr($contact); ?>" class="regular-text" placeholder="选填，加密存储" style="width:100%;max-width:400px;"></td>
            </tr>
        </table>
        <p style="margin:8px 0 0;color:#666;font-size:12px;">投稿人信息会显示在卡片上。头像留空则显示站点默认头像。</p>
    </div>
    <?php
}

// 投稿人头像媒体库选择器 JS
add_action('admin_print_footer_scripts', function () {
    global $post;
    if (!$post || $post->post_type !== 'hdfz_post') {
        return;
    }
    ?>
    <script>
    jQuery(function ($) {
        var frame;
        $('#hdfz-avatar-pick').on('click', function (e) {
            e.preventDefault();
            if (frame) { frame.open(); return; }
            frame = wp.media({
                title: '选择/上传投稿人头像',
                multiple: false,
                library: { type: 'image' },
                button: { text: '使用此图片' }
            });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                $('#hdfz_author_avatar').val(att.url);
                var $p = $('#hdfz-avatar-preview');
                $p.attr('src', att.url).show();
            });
            frame.open();
        });
    });
    </script>
    <?php
});

add_action('save_post_hdfz_post', 'hdfz_posts_save_meta');
function hdfz_posts_save_meta($id) {
    if (!isset($_POST['hdfz_post_meta_nonce']) || !wp_verify_nonce($_POST['hdfz_post_meta_nonce'], 'hdfz_post_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // 保存所属墙
    $wall_slug = sanitize_text_field($_POST['hdfz_wall'] ?? '');
    if ($wall_slug && term_exists($wall_slug, 'hdfz_wall')) {
        wp_set_object_terms($id, $wall_slug, 'hdfz_wall');
    } elseif ($wall_slug === '') {
        wp_set_object_terms($id, array(), 'hdfz_wall');
    }

    $cat = (int) ($_POST['hdfz_category'] ?? 0);
    update_post_meta($id, 'hdfz_category', $cat);
    if (!empty($_POST['hdfz_sticky'])) {
        update_post_meta($id, 'hdfz_sticky', 1);
    } else {
        delete_post_meta($id, 'hdfz_sticky');
    }
    update_post_meta($id, 'hdfz_author_name', sanitize_text_field($_POST['hdfz_author_name'] ?? ''));
    update_post_meta($id, 'hdfz_author_avatar', esc_url_raw($_POST['hdfz_author_avatar'] ?? ''));
    update_post_meta($id, 'hdfz_contact_info', hdfz_enc($_POST['hdfz_contact_info'] ?? ''));
    update_post_meta($id, 'hdfz_need_review', ($cat === 5) ? 1 : 0);
    update_post_meta($id, 'hdfz_published_to_wx', 0);
}

// ============================================================
// 3. 评论功能已关闭（第一阶段不包含评论）
// ============================================================
// 全局关闭新评论
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);

// 禁用已有内容的评论模板（防止主题调用 comments_template 出错）
add_filter('comments_template', function () {
    return __DIR__ . '/empty-comments.php';
}, 20);

// ============================================================
// 4. 接口：稿件列表/详情由 WP REST 自动提供（show_in_rest=true）：
//    GET /wp-json/wp/v2/hdfz_post?hdfz_category=&page=
//    GET /wp-json/wp/v2/hdfz_post/:id
// ============================================================

// ============================================================
// 5. 特色图片 → 壁纸（改名 + 移至醒目位置）
// ============================================================
add_action('add_meta_boxes', 'hdfz_rename_featured_image', 11);
function hdfz_rename_featured_image() {
    // 移除原有的 Featured Image meta box
    remove_meta_box('postimagediv', 'hdfz_post', 'side');
    // 重新添加，标题改为"壁纸"，放在编辑器下方（normal, high）
    add_meta_box('postimagediv', '壁纸（特色图片）', 'post_thumbnail_meta_box', 'hdfz_post', 'normal', 'high');
}

// ============================================================
// 6. 作者锁定：发布者只能以自己作为作者
// ============================================================
add_action('admin_head-post.php', 'hdfz_lock_author_box');
add_action('admin_head-post-new.php', 'hdfz_lock_author_box');
function hdfz_lock_author_box() {
    global $post;
    if (!$post || $post->post_type !== 'hdfz_post') {
        return;
    }
    ?>
    <script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        var authorDiv = document.getElementById('authordiv');
        if (authorDiv) {
            // 隐藏下拉选择，显示固定文字
            var sel = authorDiv.querySelector('select');
            var curDisplay = authorDiv.querySelector('#post_author_override');
            if (sel) sel.style.display = 'none';
            if (curDisplay) {
                var name = curDisplay.options[curDisplay.selectedIndex] ? curDisplay.options[curDisplay.selectedIndex].text : '我';
                var info = document.createElement('p');
                info.style.margin = '6px 0';
                info.style.padding = '6px 10px';
                info.style.background = '#f0f6fc';
                info.style.borderRadius = '4px';
                info.style.fontSize = '13px';
                info.innerHTML = '发布者：<strong>' + name + '</strong>（自动以当前登录用户为作者）';
                curDisplay.parentNode.insertBefore(info, curDisplay.nextSibling);
            }
        }
    });
    </script>
    <?php
}

// 保存时强制将作者设为当前用户
add_filter('wp_insert_post_data', 'hdfz_force_author', 10, 2);
function hdfz_force_author($data, $postarr) {
    if ($data['post_type'] === 'hdfz_post') {
        $data['post_author'] = get_current_user_id();
    }
    return $data;
}

// ============================================================
// 7. 编辑历史记录：保存原文快照 + 编辑者 + 时间
// ============================================================
add_action('pre_post_update', 'hdfz_capture_pre_update_snapshot', 10, 2);
function hdfz_capture_pre_update_snapshot($post_id, $data) {
    if ($data['post_type'] !== 'hdfz_post') {
        return;
    }
    $old_post = get_post($post_id);
    if (!$old_post) {
        return;
    }
    // 只在内容真正变化时记录
    if ($old_post->post_title === $data['post_title'] && $old_post->post_content === $data['post_content']) {
        return;
    }
    $history = get_post_meta($post_id, 'hdfz_edit_history', true);
    if (!is_array($history)) {
        $history = array();
    }
    $current_user = wp_get_current_user();
    $snapshot = array(
        'time'      => current_time('mysql'),
        'editor'    => $current_user->display_name ?: $current_user->user_login,
        'editor_id' => $current_user->ID,
        'title'     => $old_post->post_title,
        'content'   => $old_post->post_content,
    );
    array_unshift($history, $snapshot);
    // 限制最多 50 条历史
    if (count($history) > 50) {
        $history = array_slice($history, 0, 50);
    }
    update_post_meta($post_id, 'hdfz_edit_history', $history);
}

// 显示编辑历史 meta box
add_action('add_meta_boxes', 'hdfz_add_history_meta_box');
function hdfz_add_history_meta_box() {
    add_meta_box('hdfz_edit_history', '编辑历史', 'hdfz_render_history_box', 'hdfz_post', 'side', 'low');
}
function hdfz_render_history_box($post) {
    $history = get_post_meta($post->ID, 'hdfz_edit_history', true);
    $editors = array();
    if (is_array($history)) {
        foreach ($history as $h) {
            $editors[$h['editor_id']] = isset($editors[$h['editor_id']]) ? $editors[$h['editor_id']] + 1 : 1;
        }
    }
    $editor_count = count($editors);
    $total_edits = is_array($history) ? count($history) : 0;
    echo '<div style="font-size:13px;line-height:1.6;">';
    echo '<p><strong>历史编辑者：</strong>' . $editor_count . ' 人<br>';
    echo '<strong>累计编辑次数：</strong>' . $total_edits . ' 次</p>';

    if (!empty($history)) {
        echo '<div style="max-height:300px;overflow-y:auto;border:1px solid #eee;border-radius:6px;background:#fafafa;">';
        echo '<table style="width:100%;font-size:12px;border-collapse:collapse;">';
        echo '<tr style="background:#f0f0f1;"><th style="text-align:left;padding:6px;">时间</th><th style="text-align:left;padding:6px;">编辑者</th></tr>';
        foreach (array_slice($history, 0, 10) as $h) {
            echo '<tr style="border-top:1px solid #eee;">';
            echo '<td style="padding:6px;">' . esc_html(mb_substr($h['time'], 5, 11)) . '</td>';
            echo '<td style="padding:6px;">' . esc_html($h['editor']) . '</td>';
            echo '</tr>';
        }
        echo '</table></div>';
        if ($total_edits > 10) {
            echo '<p style="text-align:center;color:#666;margin:4px 0;">仅显示最近 10 条</p>';
        }
    } else {
        echo '<p style="color:#888;text-align:center;">暂无编辑历史</p>';
    }
    echo '</div>';
}
