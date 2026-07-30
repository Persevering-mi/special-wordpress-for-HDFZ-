<?php
/**
 * 校友墙寄语 / 投票 的简化新建/编辑表单。
 */

if (!defined('ABSPATH')) {
    exit;
}

class HDFZ_Simple_Forms {

    public static function register() {
        add_action('admin_init', [__CLASS__, 'handle_submission']);
        add_action('admin_init', [__CLASS__, 'maybe_render']);
    }

    /**
     * 根据当前 page 参数渲染对应表单。
     */
    public static function maybe_render() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return;
        }
        $page = sanitize_text_field($_GET['page'] ?? '');
        $action = sanitize_text_field($_GET['action'] ?? '');
        if (!in_array($action, array('new', 'edit'), true)) {
            return;
        }

        if ($page === 'hdfz_wall_alumni') {
            self::render_alumni_form();
            exit;
        }
        if ($page === 'hdfz_wall_vote') {
            self::render_vote_form();
            exit;
        }
    }

    /**
     * 校友墙寄语表单。
     */
    private static function render_alumni_form() {
        $post_id = (int) ($_GET['post_id'] ?? 0);
        $data = array(
            'author_name' => '',
            'school'      => '',
            'grad_year'   => date('Y'),
            'major'       => '',
            'tags'        => '',
            'content'     => '',
        );
        if ($post_id) {
            $post = get_post($post_id);
            if ($post && $post->post_type === 'hdfz_alumni') {
                $data['author_name'] = get_post_meta($post_id, 'author_name', true);
                $data['school']      = get_post_meta($post_id, 'school', true);
                $data['grad_year']   = get_post_meta($post_id, 'grad_year', true);
                $data['major']       = get_post_meta($post_id, 'major', true);
                $tags = json_decode(get_post_meta($post_id, 'tags', true), true);
                $data['tags']        = is_array($tags) ? implode(',', $tags) : '';
                $data['content']     = $post->post_content;
            }
        }
        ?>
        <div class="wrap hdfz-dashboard hdfz-alumni-form-wrap">
            <h1 class="hdfz-form-title"><?php echo $post_id ? '编辑校友寄语' : '新建校友寄语'; ?></h1>
            <p class="hdfz-form-subtitle"><?php echo $post_id ? '修改现有的校友寄语内容。' : '为校友墙新增一条寄语。'; ?></p>
            <form method="post" class="hdfz-simple-form">
                <?php wp_nonce_field('hdfz_simple_form', 'hdfz_simple_nonce'); ?>
                <input type="hidden" name="hdfz_form_type" value="alumni">
                <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">

                <div class="hdfz-form-card">
                    <h2 class="hdfz-form-section-title">基本信息</h2>
                    <div class="hdfz-form-row">
                        <label class="hdfz-form-label" for="alumni_author_name">署名</label>
                        <input type="text" id="alumni_author_name" name="author_name" value="<?php echo esc_attr($data['author_name']); ?>" class="hdfz-form-input" placeholder="如：张三 / 匿名">
                    </div>
                    <div class="hdfz-form-row">
                        <label class="hdfz-form-label" for="alumni_school">学校</label>
                        <input type="text" id="alumni_school" name="school" value="<?php echo esc_attr($data['school']); ?>" class="hdfz-form-input" placeholder="如：上海海事大学附属北蔡高级中学">
                    </div>
                    <div class="hdfz-form-grid">
                        <div>
                            <label class="hdfz-form-label" for="alumni_grad_year">毕业年份</label>
                            <input type="number" id="alumni_grad_year" name="grad_year" value="<?php echo esc_attr($data['grad_year']); ?>" min="2000" max="2100" class="hdfz-form-input">
                        </div>
                        <div>
                            <label class="hdfz-form-label" for="alumni_major">专业</label>
                            <input type="text" id="alumni_major" name="major" value="<?php echo esc_attr($data['major']); ?>" class="hdfz-form-input" placeholder="如：计算机科学与技术">
                        </div>
                    </div>
                    <div class="hdfz-form-row">
                        <label class="hdfz-form-label" for="alumni_tags">标签</label>
                        <input type="text" id="alumni_tags" name="tags" value="<?php echo esc_attr($data['tags']); ?>" class="hdfz-form-input" placeholder="逗号分隔，如：互联网,考研,工作">
                        <p class="hdfz-form-hint">用于按兴趣筛选，多个标签用英文逗号分隔</p>
                    </div>
                </div>

                <div class="hdfz-form-card">
                    <h2 class="hdfz-form-section-title">寄语内容</h2>
                    <?php wp_editor($data['content'], 'alumni_content', array(
                        'textarea_name' => 'content',
                        'teeny'         => true,
                        'textarea_rows' => 10,
                        'media_buttons' => false,
                        'teeny_buttons' => array('bold', 'italic', 'underline', 'bullist', 'numlist', 'link', 'unlink'),
                    )); ?>
                </div>

                <div class="hdfz-form-actions">
                    <button type="submit" name="hdfz_save" class="hdfz-btn hdfz-btn-primary">保存寄语</button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=hdfz_wall_alumni')); ?>" class="hdfz-btn hdfz-btn-secondary">返回列表</a>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * 投票表单。
     */
    private static function render_vote_form() {
        $post_id = (int) ($_GET['post_id'] ?? 0);
        $data = array(
            'title'      => '',
            'desc'       => '',
            'type'       => 'single',
            'max_select' => 0,
            'deadline'   => '',
            'options'    => '',
        );
        if ($post_id) {
            $post = get_post($post_id);
            if ($post && $post->post_type === 'hdfz_vote') {
                $data['title']      = $post->post_title;
                $data['desc']       = $post->post_content;
                $data['type']       = get_post_meta($post_id, 'hdfz_vote_type', true) ?: 'single';
                $data['max_select'] = (int) get_post_meta($post_id, 'hdfz_vote_max_select', true);
                $deadline = get_post_meta($post_id, 'hdfz_vote_deadline', true);
                $data['deadline']   = $deadline ? str_replace(' ', 'T', $deadline) : '';
                $opts = json_decode(get_post_meta($post_id, 'hdfz_vote_options', true), true) ?: array();
                $data['options']    = implode("\n", $opts);
            }
        }
        ?>
        <div class="wrap hdfz-dashboard">
            <h1><?php echo $post_id ? '编辑投票' : '新建投票'; ?></h1>
            <form method="post" class="hdfz-simple-form">
                <?php wp_nonce_field('hdfz_simple_form', 'hdfz_simple_nonce'); ?>
                <input type="hidden" name="hdfz_form_type" value="vote">
                <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">

                <table class="form-table">
                    <tr>
                        <th><label for="vote_title">投票标题</label></th>
                        <td><input type="text" id="vote_title" name="title" value="<?php echo esc_attr($data['title']); ?>" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label for="vote_desc">说明</label></th>
                        <td><?php wp_editor($data['desc'], 'vote_desc', array('textarea_name' => 'desc', 'teeny' => true, 'textarea_rows' => 5)); ?></td>
                    </tr>
                    <tr>
                        <th><label for="vote_type">类型</label></th>
                        <td>
                            <select id="vote_type" name="type">
                                <option value="single" <?php selected($data['type'], 'single'); ?>>单选</option>
                                <option value="multi" <?php selected($data['type'], 'multi'); ?>>多选</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="vote_max_select">最多可选</label></th>
                        <td><input type="number" id="vote_max_select" name="max_select" value="<?php echo esc_attr($data['max_select']); ?>" min="0" class="small-text"> <span class="description">多选时生效，0 表示全部</span></td>
                    </tr>
                    <tr>
                        <th><label for="vote_deadline">截止时间</label></th>
                        <td><input type="datetime-local" id="vote_deadline" name="deadline" value="<?php echo esc_attr($data['deadline']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="vote_options">选项</label></th>
                        <td><textarea id="vote_options" name="options" rows="6" class="regular-text" required placeholder="每行一个选项"><?php echo esc_textarea($data['options']); ?></textarea></td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" name="hdfz_save" class="button button-primary">保存</button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=hdfz_wall_vote')); ?>" class="button">返回</a>
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * 处理表单提交。
     */
    public static function handle_submission() {
        if (empty($_POST['hdfz_save']) || empty($_POST['hdfz_simple_nonce'])) {
            return;
        }
        if (!wp_verify_nonce(sanitize_text_field($_POST['hdfz_simple_nonce']), 'hdfz_simple_form')) {
            wp_die('安全校验失败');
        }

        $form_type = sanitize_text_field($_POST['hdfz_form_type'] ?? '');
        $post_id   = (int) ($_POST['post_id'] ?? 0);

        if (!current_user_can('edit_posts')) {
            wp_die('无权限');
        }

        if ($form_type === 'alumni') {
            self::save_alumni($post_id);
        } elseif ($form_type === 'vote') {
            self::save_vote($post_id);
        }
    }

    private static function save_alumni($post_id) {
        $author_name = sanitize_text_field($_POST['author_name'] ?? '');
        $school      = sanitize_text_field($_POST['school'] ?? '');
        $grad_year   = absint($_POST['grad_year'] ?? 0);
        $major       = sanitize_text_field($_POST['major'] ?? '');
        $tags_raw    = sanitize_text_field($_POST['tags'] ?? '');
        $content     = wp_kses_post($_POST['content'] ?? '');

        $title = $author_name ? $author_name . ' 的寄语' : '匿名校友的寄语';
        $tags  = array_values(array_filter(array_map('trim', explode(',', $tags_raw))));

        $args = array(
            'post_title'   => $title,
            'post_content' => $content,
            'post_type'    => 'hdfz_alumni',
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
        );
        if ($post_id) {
            $args['ID'] = $post_id;
        }
        $pid = wp_insert_post($args, true);
        if (is_wp_error($pid)) {
            wp_die($pid->get_error_message());
        }

        update_post_meta($pid, 'author_name', $author_name);
        update_post_meta($pid, 'school', $school);
        update_post_meta($pid, 'grad_year', $grad_year);
        update_post_meta($pid, 'major', $major);
        update_post_meta($pid, 'tags', wp_json_encode(array_map('sanitize_text_field', $tags)));

        wp_safe_redirect(admin_url('admin.php?page=hdfz_wall_alumni'));
        exit;
    }

    private static function save_vote($post_id) {
        $title      = sanitize_text_field($_POST['title'] ?? '');
        $desc       = wp_kses_post($_POST['desc'] ?? '');
        $type       = in_array($_POST['type'] ?? 'single', array('single', 'multi'), true) ? $_POST['type'] : 'single';
        $max_select = (int) ($_POST['max_select'] ?? 0);
        $deadline   = sanitize_text_field($_POST['deadline'] ?? '');
        $options    = array_values(array_filter(array_map('trim', explode("\n", sanitize_textarea_field($_POST['options'] ?? ''))), function ($o) {
            return $o !== '';
        }));

        if (empty($title)) {
            wp_die('标题不能为空');
        }
        if (count($options) < 2) {
            wp_die('至少需要 2 个选项');
        }
        if (empty($deadline)) {
            $deadline = date('Y-m-d H:i:s', current_time('timestamp') + 7 * 86400);
        } else {
            $deadline = str_replace('T', ' ', $deadline) . ':00';
        }

        $args = array(
            'post_title'   => $title,
            'post_content' => $desc,
            'post_type'    => 'hdfz_vote',
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
        );
        if ($post_id) {
            $args['ID'] = $post_id;
        }
        $pid = wp_insert_post($args, true);
        if (is_wp_error($pid)) {
            wp_die($pid->get_error_message());
        }

        update_post_meta($pid, 'hdfz_vote_options', wp_json_encode($options, JSON_UNESCAPED_UNICODE));
        update_post_meta($pid, 'hdfz_vote_type', $type);
        update_post_meta($pid, 'hdfz_vote_max_select', $max_select);
        update_post_meta($pid, 'hdfz_vote_deadline', $deadline);

        wp_safe_redirect(admin_url('admin.php?page=hdfz_wall_vote'));
        exit;
    }

}
