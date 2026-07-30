<?php
/**
 * 校园墙 WP_List_Table — 标准 WordPress 表格样式，含操作提示条。
 */

if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class HDFZ_Wall_List_Table extends WP_List_Table {

    private $type;
    private $label;
    private $post_type;

    public function __construct($type, $label) {
        parent::__construct(array(
            'singular' => 'wall_item',
            'plural'   => 'wall_items',
            'ajax'     => false,
        ));
        $this->type  = $type;
        $this->label = $label;
        $this->post_type = self::resolve_pt($type);
    }

    private static function resolve_pt($type) {
        if (in_array($type, array('hdfz_vote', 'hdfz_alumni'), true)) return $type;
        return 'hdfz_post';
    }

    // ── 列定义 ──
    public function get_columns() {
        return array(
            'cb'           => '<input type="checkbox"/>',
            'title'        => '标题 / 内容',
            'author_name'  => '投稿人',
            'admin_name'   => '提交者（管理员）',
            'date'         => '发布时间',
            'status'       => '状态',
        );
    }

    // ── 准备数据 ──
    public function prepare_items() {
        $per_page = 20;
        $paged    = max(1, (int) ($_GET['paged'] ?? 1));
        $search   = sanitize_text_field($_GET['s'] ?? '');
        $status   = sanitize_text_field($_GET['post_status'] ?? 'publish');

        $args = array(
            'post_type'      => $this->post_type,
            'post_status'    => $status,
            'posts_per_page' => $per_page,
            'paged'          => $paged,
        );

        if ($this->type === 'hdfz_alumni') {
            $args['post_type'] = 'hdfz_alumni';
        } elseif ($this->type === 'hdfz_vote') {
            $args['post_type'] = 'hdfz_vote';
        } elseif ($this->type && taxonomy_exists('hdfz_wall') && term_exists($this->type, 'hdfz_wall')) {
            $args['tax_query'] = array(array(
                'taxonomy' => 'hdfz_wall',
                'field'    => 'slug',
                'terms'    => $this->type,
            ));
        }
        if ($search) $args['s'] = $search;

        $query = new WP_Query($args);
        $items = array();
        foreach ($query->posts as $p) {
            $items[] = array(
                'ID'           => $p->ID,
                'title'        => $p->post_title,
                'content'      => $p->post_content,
                'author_name'  => get_post_meta($p->ID, 'hdfz_author_name', true) ?: '匿名投稿',
                'admin_id'     => $p->post_author,
                'date'         => $p->post_date,
                'post_status'  => $p->post_status,
            );
        }

        $this->items       = $items;
        $this->_column_headers = array(
            $this->get_columns(),
            array(),  // no hidden columns
            array(),  // no sortable columns
        );
        $this->set_pagination_args(array(
            'total_items' => (int) $query->found_posts,
            'per_page'    => $per_page,
            'total_pages' => $query->max_num_pages,
        ));
        wp_reset_postdata();
    }

    // ── 默认列 ──
    public function column_default($item, $column_name) {
        return esc_html($item[$column_name] ?? '');
    }

    // ── Checkbox ──
    public function column_cb($item) {
        return '<input type="checkbox" name="post_ids[]" value="' . esc_attr($item['ID']) . '" />';
    }

    // ── 标题列（+ 操作链接） ──
    public function column_title($item) {
        $base = admin_url('admin.php?page=' . sanitize_text_field($_GET['page']));
        $title = esc_html($item['title']);
        $content = wp_strip_all_tags($item['content'] ?? '');
        if (mb_strlen($content) > 80) $content = mb_substr($content, 0, 80) . '…';
        $output = '<strong>' . $title . '</strong>'
                . '<div style="color:#666;font-size:12px;">' . esc_html($content) . '</div>';

        $actions = array();
        $nonce = wp_create_nonce('hdfz_action_' . $item['ID']);
        if ($item['post_status'] !== 'trash') {
            if (in_array($this->type, array('hdfz_alumni', 'hdfz_vote'), true)) {
                $actions['edit'] = '<a href="' . esc_url($base . '&action=edit&post_id=' . $item['ID']) . '">修改</a>';
            } else {
                $actions['edit'] = '<a href="' . esc_url(admin_url('post.php?action=edit&post=' . $item['ID'])) . '">修改</a>';
            }
            if ($item['post_status'] === 'publish') {
                $actions['unpublish'] = '<a href="' . esc_url($base . '&action=unpublish&post_id=' . $item['ID'] . '&_wpnonce=' . $nonce) . '" onclick="return confirm(\'确定下撤？\')">下撤</a>';
            } else {
                $actions['publish'] = '<a href="' . esc_url($base . '&action=publish&post_id=' . $item['ID'] . '&_wpnonce=' . $nonce) . '">上架</a>';
            }
            $actions['trash'] = '<a href="' . esc_url($base . '&action=trash&post_id=' . $item['ID'] . '&_wpnonce=' . $nonce) . '" onclick="return confirm(\'确定移入垃圾桶？\')" style="color:#b32d2e;">移至垃圾桶</a>';
        } else {
            $actions['restore'] = '<a href="' . esc_url($base . '&action=restore&post_id=' . $item['ID'] . '&_wpnonce=' . $nonce) . '">恢复</a>';
            $actions['delete'] = '<a href="' . esc_url($base . '&action=delete&post_id=' . $item['ID'] . '&_wpnonce=' . $nonce) . '" onclick="return confirm(\'确定彻底删除？不可恢复！\')" style="color:#b32d2e;">彻底删除</a>';
        }
        return $output . $this->row_actions($actions);
    }

    // ── 管理员列 ──
    public function column_admin_name($item) {
        $admin = get_user_by('id', $item['admin_id']);
        return esc_html($admin ? $admin->display_name : '(系统)');
    }

    // ── 状态列 ──
    public function column_status($item) {
        $map = array('publish' => '已上架', 'draft' => '已下撤', 'trash' => '已删除', 'pending' => '待审核');
        return $map[$item['post_status']] ?? $item['post_status'];
    }
}
