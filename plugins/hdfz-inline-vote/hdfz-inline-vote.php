<?php
/**
 * Plugin Name: HDFZ Inline Vote
 * Description: 编辑器内嵌投票——在稿件中插入可交互投票组件（短代码 + AJAX）。轻量级重写，仅含必须组件。
 * Version: 1.0.0
 * Author: 方博毅
 */

if (!defined('ABSPATH')) exit;

define('HDFZ_INLINE_VOTE_PATH', plugin_dir_path(__FILE__));
define('HDFZ_INLINE_VOTE_URL', plugin_dir_url(__FILE__));

// ── 激活：建表 ──────────────────────────────────
register_activation_hook(__FILE__, function () {
    global $wpdb;
    $table = $wpdb->prefix . 'hdfz_vote_records';
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE IF NOT EXISTS $table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        vote_id bigint(20) NOT NULL,
        ip varchar(45) NOT NULL DEFAULT '',
        option_idx int(11) NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY vote_id (vote_id),
        KEY vote_ip (vote_id, ip)
    ) $charset;");
});

// ── 注册 CPT（存储投票数据） ──────────────────────
add_action('init', function () {
    register_post_type('hdfz_vote_card', array(
        'labels' => array(
            'name'          => '投票卡片',
            'singular_name' => '投票',
            'add_new'       => '新建投票',
            'edit_item'     => '编辑投票',
        ),
        'public'       => false,
        'show_ui'      => false,  // 彻底隐藏，只通过短代码使用
        'show_in_menu' => false,
        'supports'     => array('title'),
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ));
});

// ── Shortcode ──────────────────────────────────
add_shortcode('hdfz_vote_card', 'hdfz_inline_vote_card_shortcode');
function hdfz_inline_vote_card_shortcode($atts) {
    $atts = shortcode_atts(array('id' => 0), $atts);
    $id = (int) $atts['id'];
    if (!$id) return '<p style="color:#c00;">投票未指定</p>';
    $post = get_post($id);
    if (!$post || $post->post_type !== 'hdfz_vote_card') return '<p style="color:#c00;">投票不存在</p>';

    $options = get_post_meta($id, 'hdfz_vote_opts', true) ?: array();
    if (!is_array($options) || count($options) < 2) return '<p style="color:#c00;">投票配置异常</p>';

    $title = $post->post_title ?: '投票';
    $deadline = get_post_meta($id, 'hdfz_vote_deadline', true);
    $total = hdfz_vote_total($id);
    $voter_ip = hdfz_voter_ip();
    $voted = hdfz_vote_has_voted($id, $voter_ip);

    $html = '<div class="hdfz-vote-card" data-vote-id="' . $id . '" data-voted="' . ($voted ? '1' : '0') . '">';
    $html .= '<div class="hdfz-vote-title">' . esc_html($title) . '</div>';
    $html .= '<div class="hdfz-vote-opts">';
    foreach ($options as $i => $opt) {
        $count = hdfz_vote_count($id, $i);
        $pct = $total > 0 ? round($count / $total * 100) : 0;
        $disabled = $voted ? ' disabled' : '';
        $html .= '<div class="hdfz-vote-opt" data-idx="' . $i . '">';
        if ($voted) {
            $html .= '<div class="hdfz-vote-row"><span class="hdfz-vote-label">' . esc_html($opt) . '</span><span class="hdfz-vote-pct">' . $pct . '%</span></div>';
            $html .= '<div class="hdfz-vote-bar-wrap"><div class="hdfz-vote-bar" style="width:' . $pct . '%"></div></div>';
        } else {
            $html .= '<button type="button" class="hdfz-vote-btn" data-idx="' . $i . '"' . $disabled . '>' . esc_html($opt) . '</button>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';
    if ($voted) {
        $html .= '<div class="hdfz-vote-foot"><span>共 ' . $total . ' 票</span></div>';
    } elseif ($deadline) {
        $html .= '<div class="hdfz-vote-foot"><span>截止：' . esc_html(str_replace('T', ' ', $deadline)) . '</span></div>';
    }
    $html .= '</div>';
    return $html;
}

function hdfz_vote_total($id) {
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT ip) FROM {$wpdb->prefix}hdfz_vote_records WHERE vote_id = %d", $id
    ));
}
function hdfz_vote_count($id, $idx) {
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}hdfz_vote_records WHERE vote_id = %d AND option_idx = %d", $id, $idx
    ));
}
function hdfz_vote_has_voted($id, $ip) {
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare(
        "SELECT 1 FROM {$wpdb->prefix}hdfz_vote_records WHERE vote_id = %d AND ip = %s", $id, $ip
    ));
}
function hdfz_voter_ip() {
    $ip = '';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    return filter_var(trim($ip), FILTER_VALIDATE_IP) ?: '0.0.0.0';
}

// ── AJAX：投票（面向公众，无需登录，按 IP 限投） ──
// 注意：action/nonce 使用 hdfz_inline_ 前缀，避免与 hdfz-vote 插件冲突
add_action('wp_ajax_nopriv_hdfz_inline_cast_vote', 'hdfz_inline_cast_vote');
add_action('wp_ajax_hdfz_inline_cast_vote', 'hdfz_inline_cast_vote');
function hdfz_inline_cast_vote() {
    check_ajax_referer('hdfz_inline_vote', 'nonce');
    $vote_id = (int) ($_POST['vote_id'] ?? 0);
    $idx = (int) ($_POST['idx'] ?? -1);
    if (!$vote_id || $idx < 0) wp_send_json_error('参数错误');
    $ip = hdfz_voter_ip();
    if (hdfz_vote_has_voted($vote_id, $ip)) wp_send_json_error('同一个 IP 只能投 1 票');
    $uid = get_current_user_id();
    if (hdfz_vote_has_voted($vote_id, $uid)) wp_send_json_error('你已经投过票了');
    $opts = get_post_meta($vote_id, 'hdfz_vote_opts', true);
    if (!is_array($opts) || !isset($opts[$idx])) wp_send_json_error('选项不存在');
    global $wpdb;
    $wpdb->insert($wpdb->prefix . 'hdfz_vote_records', array(
        'vote_id' => $vote_id, 'ip' => $ip, 'option_idx' => $idx
    ), array('%d', '%s', '%d'));
    // 返回最新结果
    $total = hdfz_vote_total($vote_id);
    $results = array();
    foreach ($opts as $i => $o) {
        $results[] = array('idx' => $i, 'text' => $o, 'count' => hdfz_vote_count($vote_id, $i), 'pct' => $total > 0 ? round(hdfz_vote_count($vote_id, $i) / $total * 100) : 0);
    }
    wp_send_json_success(array('total' => $total, 'results' => $results));
}

// ── 前端样式+JS ────────────────────────────────
add_action('wp_enqueue_scripts', function () {
    if (get_query_var('post_type') === 'hdfz_post' || is_singular()) {
        wp_enqueue_style('dashicons');
        echo '<style>
            .hdfz-vote-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px 20px; margin:16px 0; box-shadow:0 1px 4px rgba(0,0,0,0.04); }
            .hdfz-vote-title { font-size:15px; font-weight:700; color:#1B4F8C; margin-bottom:12px; }
            .hdfz-vote-opts { display:flex; flex-direction:column; gap:8px; }
            .hdfz-vote-opt { }
            .hdfz-vote-row { display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px; }
            .hdfz-vote-label { color:#333; }
            .hdfz-vote-pct { color:#1B4F8C; font-weight:600; }
            .hdfz-vote-bar-wrap { height:8px; background:#f0f0f0; border-radius:4px; overflow:hidden; }
            .hdfz-vote-bar { height:100%; background:#1B4F8C; border-radius:4px; transition:width 0.3s; }
            .hdfz-vote-btn { display:block; width:100%; text-align:left; padding:10px 14px; border:1px solid #d1d5db; border-radius:8px; background:#f9fafb; cursor:pointer; font-size:14px; color:#374151; transition:all 0.15s; }
            .hdfz-vote-btn:hover { border-color:#1B4F8C; background:#f0f6fc; color:#1B4F8C; }
            .hdfz-vote-btn:disabled { opacity:0.5; cursor:not-allowed; }
            .hdfz-vote-foot { margin-top:10px; font-size:12px; color:#9ca3af; text-align:center; }
        </style>';
    }
});

add_action('wp_footer', function () {
    if (!is_singular('hdfz_post') && !is_post_type_archive('hdfz_post')) return;
    ?>
    <script>
    (function($) {
        $(document).on('click', '.hdfz-vote-btn', function() {
            var btn = $(this);
            var card = btn.closest('.hdfz-vote-card');
            var voteId = card.data('vote-id');
            var idx = btn.data('idx');
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'hdfz_inline_cast_vote',
                vote_id: voteId,
                idx: idx,
                nonce: '<?php echo wp_create_nonce('hdfz_inline_vote'); ?>'
            }, function(res) {
                if (res.success) {
                    card.data('voted', '1');
                    var html = '<div class="hdfz-vote-opts">';
                    $.each(res.data.results, function(i, r) {
                        html += '<div class="hdfz-vote-opt">';
                        html += '<div class="hdfz-vote-row"><span class="hdfz-vote-label">' + r.text + '</span><span class="hdfz-vote-pct">' + r.pct + '%</span></div>';
                        html += '<div class="hdfz-vote-bar-wrap"><div class="hdfz-vote-bar" style="width:' + r.pct + '%"></div></div>';
                        html += '</div>';
                    });
                    html += '</div>';
                    html += '<div class="hdfz-vote-foot"><span>共 ' + res.data.total + ' 票</span></div>';
                    card.find('.hdfz-vote-opts').replaceWith(html);
                } else {
                    alert(res.data || '投票失败');
                }
            }, 'json');
        });
    })(jQuery);
    </script>
    <?php
});

// ── AJAX：创建投票（供 TinyMCE 按钮调用） ──────────
add_action('wp_ajax_hdfz_create_inline_vote', 'hdfz_create_inline_vote');
function hdfz_create_inline_vote() {
    check_ajax_referer('hdfz_inline_vote', 'nonce');
    if (!current_user_can('edit_posts')) wp_send_json_error('无权限');
    $title = sanitize_text_field($_POST['title'] ?? '');
    $opts_raw = $_POST['options'] ?? '';
    $deadline = sanitize_text_field($_POST['deadline'] ?? '');
    if (!$title || !$opts_raw) wp_send_json_error('标题和选项不能为空');
    $opts = array_values(array_filter(array_map('trim', explode("\n", $opts_raw))));
    if (count($opts) < 2) wp_send_json_error('至少需要 2 个选项');
    $id = wp_insert_post(array(
        'post_title'   => $title . '（投票）',
        'post_type'    => 'hdfz_vote_card',
        'post_status'  => 'publish',
    ), true);
    if (is_wp_error($id)) wp_send_json_error($id->get_error_message());
    update_post_meta($id, 'hdfz_vote_opts', $opts);
    if ($deadline) update_post_meta($id, 'hdfz_vote_deadline', $deadline);
    wp_send_json_success(array('id' => $id));
}

// ── TinyMCE 按钮 ────────────────────────────────
add_filter('mce_external_plugins', function ($plugins) {
    $plugins['hdfz_inline_vote'] = HDFZ_INLINE_VOTE_URL . 'assets/vote-tinymce.js';
    return $plugins;
});
add_filter('mce_buttons', function ($buttons) {
    $buttons[] = '|';  // 分隔符
    $buttons[] = 'hdfz_inline_vote';
    return $buttons;
});
// 传递 AJAX URL 和 nonce 给 TinyMCE
add_action('before_wp_tiny_mce', function () {
    ?>
    <script>
    (function(){
        if (typeof tinyMCE !== 'undefined' && tinyMCE.get('content')) {
            tinyMCE.get('content').settings.hdfzVoteNonce = '<?php echo wp_create_nonce('hdfz_inline_vote'); ?>';
            tinyMCE.get('content').settings.hdfzAjaxUrl = '<?php echo admin_url('admin-ajax.php'); ?>';
        }
        if (typeof tinymce !== 'undefined' && tinymce.settings) {
            tinymce.settings.hdfzVoteNonce = '<?php echo wp_create_nonce('hdfz_inline_vote'); ?>';
            tinymce.settings.hdfzAjaxUrl = '<?php echo admin_url('admin-ajax.php'); ?>';
        }
    })();
    </script>
    <?php
});

// 备用：编辑器右侧"插入投票"meta box（不论工具栏满没满都能用）
add_action('add_meta_boxes', function () {
    $screens = array('hdfz_post', 'hdfz_changelog', 'page', 'post');
    foreach ($screens as $screen) {
        add_meta_box(
            'hdfz_inline_vote_box',
            '🗳 插入可交互投票',
            'hdfz_inline_vote_meta_box',
            $screen,
            'side',
            'high'
        );
    }
});
function hdfz_inline_vote_meta_box($post) {
    $nonce = wp_create_nonce('hdfz_inline_vote');
    ?>
    <div style="display:flex;flex-direction:column;gap:8px;">
        <input type="text" id="hdfz-vote-meta-title" placeholder="投票标题" class="widefat">
        <textarea id="hdfz-vote-meta-options" rows="5" placeholder="选项（每行一个）" class="widefat" style="resize:vertical;"></textarea>
        <input type="text" id="hdfz-vote-meta-deadline" placeholder="截止时间（选填）" class="widefat">
        <button type="button" id="hdfz-vote-meta-create" class="button button-primary">创建并插入到光标处</button>
        <p class="description">填写后点「创建」会在主编辑器光标处插入 [hdfz_vote_card id=N]，前端按 IP 限 1 票。</p>
    </div>
    <script>
    (function($){
        $('#hdfz-vote-meta-create').on('click', function(){
            var title = $('#hdfz-vote-meta-title').val().trim();
            var opts = $('#hdfz-vote-meta-options').val();
            var deadline = $('#hdfz-vote-meta-deadline').val().trim();
            if (!title || !opts.trim()) { alert('请填标题和选项'); return; }
            var $btn = $(this).prop('disabled', true).text('创建中…');
            $.post(ajaxurl, {
                action: 'hdfz_create_inline_vote',
                nonce: '<?php echo $nonce; ?>',
                title: title, options: opts, deadline: deadline
            }, function(res){
                if (res.success) {
                    if (typeof tinyMCE !== 'undefined' && tinyMCE.get('content')) {
                        tinyMCE.get('content').insertContent('[hdfz_vote_card id="' + res.data.id + '"]');
                    } else {
                        var c = $('#content').val() || '';
                        $('#content').val(c + '\n\n[hdfz_vote_card id="' + res.data.id + '"]');
                    }
                    $btn.text('已插入 ✓');
                    setTimeout(function(){ $btn.prop('disabled', false).text('创建并插入到光标处'); }, 1500);
                } else {
                    alert(res.data || '创建失败');
                    $btn.prop('disabled', false).text('创建并插入到光标处');
                }
            }, 'json');
        });
    })(jQuery);
    </script>
    <?php
}
