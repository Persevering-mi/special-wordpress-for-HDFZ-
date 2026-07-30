<?php
/**
 * 校园墙统一表格管理界面（WP_List_Table + 操作提示条）。
 */

if (!defined('ABSPATH')) {
    exit;
}

class HDFZ_Wall_Table {

    /**
     * 渲染某个墙/类型的管理表格。
     */
    public static function render($type, $label) {
        self::show_notices();

        // 工具栏
        $base_url = admin_url('admin.php?page=' . sanitize_text_field($_GET['page']));
        if ($type === 'hdfz_alumni') {
            $new_url = admin_url('admin.php?page=hdfz_wall_alumni&action=new');
        } elseif ($type === 'hdfz_vote') {
            $new_url = admin_url('admin.php?page=hdfz_wall_vote&action=new');
        } else {
            $new_url = admin_url('post-new.php?post_type=hdfz_post&wall=' . $type);
        }
        $search   = sanitize_text_field($_GET['s'] ?? '');
        $status   = sanitize_text_field($_GET['post_status'] ?? 'publish');
        ?>
        <div class="wrap hdfz-dashboard">
            <h1><?php echo esc_html($label); ?>管理</h1>

            <div class="hdfz-toolbar">
                <a href="<?php echo esc_url($new_url); ?>" class="button button-primary">新建</a>
                <form method="get" class="hdfz-search-form">
                    <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>">
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="搜索标题 / 投稿人">
                    <?php submit_button('搜索', '', '', false); ?>
                </form>
            </div>

            <ul class="subsubsub">
                <li><a href="<?php echo esc_url($base_url); ?>" class="<?php echo $status === 'publish' ? 'current' : ''; ?>">已上架</a> |</li>
                <li><a href="<?php echo esc_url($base_url . '&post_status=draft'); ?>" class="<?php echo $status === 'draft' ? 'current' : ''; ?>">已下撤</a> |</li>
                <li><a href="<?php echo esc_url($base_url . '&post_status=trash'); ?>" class="<?php echo $status === 'trash' ? 'current' : ''; ?>">垃圾桶</a></li>
            </ul>

            <?php
            $table = new HDFZ_Wall_List_Table($type, $label);
            $table->prepare_items();
            $table->display();
            ?>
        </div>
        <?php
    }

    /**
     * 显示操作提示条（成功/失败）。
     */
    private static function show_notices() {
        $msg = sanitize_text_field($_GET['hdfz_msg'] ?? '');
        if (!$msg) return;
        $map = array(
            'published'   => array('success', '已上架。'),
            'unpublished' => array('success', '已下撤。'),
            'trashed'     => array('success', '已移至垃圾桶。'),
            'restored'    => array('success', '已恢复。'),
            'deleted'     => array('success', '已彻底删除。'),
            'error'       => array('error',   '操作失败。'),
        );
        $info = $map[$msg] ?? null;
        if (!$info) return;
        $class = $info[0] === 'error' ? 'notice notice-error' : 'notice notice-success';
        echo '<div class="' . $class . ' is-dismissible" style="margin-top:10px;"><p>' . esc_html($info[1]) . '</p></div>';
    }

    /**
     * 处理表格操作请求（旧方法已被 early_handle_actions 替代，仅保留）。
     */
    private static function handle_actions() {
        return;
    }

    /**
     * 渲染回收站（聚合所有 CPT）。
     */
    public static function render_trash() {
        self::show_notices();
        $base_url = admin_url('admin.php?page=hdfz_trash');
        $paged = max(1, (int) ($_GET['paged'] ?? 1));

        $query = new WP_Query(array(
            'post_type'      => array('hdfz_post', 'hdfz_vote', 'hdfz_alumni', 'page'),
            'post_status'    => 'trash',
            'posts_per_page' => 20,
            'paged'          => $paged,
        ));
        ?>
        <div class="wrap hdfz-dashboard">
            <h1>回收站</h1>
            <table class="wp-list-table widefat fixed striped hdfz-table">
                <thead>
                    <tr>
                        <th>标题</th>
                        <th>类型</th>
                        <th>提交者</th>
                        <th>删除时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($query->have_posts()) : ?>
                        <?php while ($query->have_posts()) : $query->the_post(); ?>
                            <tr>
                                <td><?php the_title(); ?></td>
                                <td><?php echo esc_html(get_post_type_object(get_post_type())->label ?? get_post_type()); ?></td>
                                <td><?php echo esc_html(get_the_author()); ?></td>
                                <td><?php echo esc_html(get_post()->post_modified); ?></td>
                                <td>
                                    <a href="<?php echo esc_url($base_url . '&action=restore&post_id=' . get_the_ID() . '&_wpnonce=' . wp_create_nonce('hdfz_action_' . get_the_ID())); ?>">恢复</a> ·
                                    <a href="<?php echo esc_url($base_url . '&action=delete&post_id=' . get_the_ID() . '&_wpnonce=' . wp_create_nonce('hdfz_action_' . get_the_ID())); ?>" onclick="return confirm('确定彻底删除？不可恢复！')" style="color:#b32d2e;">彻底删除</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <tr><td colspan="5" style="text-align:center;">回收站为空</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="tablenav">
                <?php
                echo paginate_links(array(
                    'base'      => add_query_arg('paged', '%#%', $base_url),
                    'format'    => '',
                    'current'   => $paged,
                    'total'     => $query->max_num_pages,
                    'prev_text' => '上一页',
                    'next_text' => '下一页',
                ));
                ?>
            </div>
        </div>
        <?php
        wp_reset_postdata();
    }
}

/**
 * 早期处理：所有墙表格操作（必须在页面输出 header 前完成重定向）
 * 解决 "headers already sent" 警告
 */
add_action('admin_init', 'hdfz_early_handle_actions', 5);
function hdfz_early_handle_actions() {
    if (empty($_GET['action']) || empty($_GET['post_id'])) {
        return;
    }
    $page = $_GET['page'] ?? '';
    if (strpos($page, 'hdfz_') !== 0) {
        return;
    }
    $action  = sanitize_text_field($_GET['action']);
    $post_id = (int) $_GET['post_id'];
    $nonce   = sanitize_text_field($_GET['_wpnonce'] ?? '');

    if (!wp_verify_nonce($nonce, 'hdfz_action_' . $post_id)) {
        return;
    }
    $post = get_post($post_id);
    if (!$post) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        wp_die('无权限');
    }

    $msg = '';
    switch ($action) {
        case 'unpublish':
            wp_update_post(array('ID' => $post_id, 'post_status' => 'draft'));
            $msg = 'unpublished';
            break;
        case 'publish':
            wp_update_post(array('ID' => $post_id, 'post_status' => 'publish'));
            $msg = 'published';
            break;
        case 'trash':
            wp_trash_post($post_id);
            $msg = 'trashed';
            break;
        case 'restore':
            wp_untrash_post($post_id);
            $msg = 'restored';
            break;
        case 'delete':
            wp_delete_post($post_id, true);
            $msg = 'deleted';
            break;
        default:
            return;
    }

    $url = remove_query_arg(array('action', 'post_id', '_wpnonce'));
    $url = add_query_arg('hdfz_msg', $msg, $url);
    wp_safe_redirect($url);
    exit;
}
