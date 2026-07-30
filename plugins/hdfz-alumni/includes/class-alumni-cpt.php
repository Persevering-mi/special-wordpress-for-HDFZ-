<?php
/**
 * 注册 hdfz_alumni 自定义文章类型（CPT）及其 postmeta 字段。
 *
 * @package Hdfz_Alumni
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Hdfz_Alumni_CPT {

    /**
     * 注册 CPT 和 postmeta 的 WordPress 钩子。
     */
    public function register() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_hdfz_alumni', array( $this, 'save_meta' ), 10, 2 );
        add_action( 'rest_api_init', array( $this, 'register_rest_fields' ) );
    }

    /**
     * 注册 hdfz_alumni 自定义文章类型。
     */
    public function register_post_type() {
        $labels = array(
            'name'               => '校友墙',
            'singular_name'      => '校友寄语',
            'menu_name'          => '校友墙',
            'add_new'            => '发布寄语',
            'add_new_item'       => '发布校友寄语',
            'edit_item'          => '编辑校友寄语',
            'new_item'           => '新寄语',
            'view_item'          => '查看寄语',
            'search_items'       => '搜索校友',
            'not_found'          => '未找到校友寄语',
            'not_found_in_trash' => '回收站中没有寄语',
            'all_items'          => '所有寄语',
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'has_archive'        => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_rest'       => true,           // 启用 REST API
            'rest_base'          => 'hdfz_alumni',
            'menu_position'      => 25,
            'menu_icon'          => 'dashicons-groups',
            'supports'           => array( 'title', 'editor', 'author' ),
            'rewrite'            => array( 'slug' => 'alumni' ),
            'capability_type'    => 'post',
        );

        register_post_type( 'hdfz_alumni', $args );
    }

    /**
     * 在后台编辑界面添加自定义 meta box。
     */
    public function add_meta_boxes() {
        add_meta_box(
            'hdfz_alumni_details',
            '校友信息',
            array( $this, 'render_meta_box' ),
            'hdfz_alumni',
            'normal',
            'high'
        );
    }

    /**
     * 渲染 meta box 表单。
     *
     * @param WP_Post $post 当前文章对象。
     */
    public function render_meta_box( $post ) {
        // Nonce 安全校验
        wp_nonce_field( 'hdfz_alumni_save_meta', 'hdfz_alumni_nonce' );

        $author_name = get_post_meta( $post->ID, 'author_name', true );
        $grad_year   = get_post_meta( $post->ID, 'grad_year', true );
        $major       = get_post_meta( $post->ID, 'major', true );
        $school      = get_post_meta( $post->ID, 'school', true );
        $tags        = get_post_meta( $post->ID, 'tags', true );
        ?>
        <table class="form-table">
            <tr>
                <th><label for="hdfz_author_name">署名</label></th>
                <td><input type="text" id="hdfz_author_name" name="author_name"
                           value="<?php echo esc_attr( $author_name ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="hdfz_grad_year">毕业年份</label></th>
                <td><input type="number" id="hdfz_grad_year" name="grad_year"
                           value="<?php echo esc_attr( $grad_year ); ?>" min="2000" max="2100" class="small-text" /></td>
            </tr>
            <tr>
                <th><label for="hdfz_major">专业</label></th>
                <td><input type="text" id="hdfz_major" name="major"
                           value="<?php echo esc_attr( $major ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="hdfz_school">学校</label></th>
                <td><input type="text" id="hdfz_school" name="school"
                           value="<?php echo esc_attr( $school ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="hdfz_tags">标签</label></th>
                <td>
                    <input type="text" id="hdfz_tags" name="tags"
                           value="<?php echo esc_attr( $tags ); ?>" class="regular-text" />
                    <p class="description">JSON 数组格式，如 ["计算机","互联网"]</p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * 保存自定义 meta 字段。
     *
     * @param int     $post_id 文章 ID。
     * @param WP_Post $post    文章对象。
     */
    public function save_meta( $post_id, $post ) {
        // Nonce 校验
        if ( ! isset( $_POST['hdfz_alumni_nonce'] ) ||
             ! wp_verify_nonce( $_POST['hdfz_alumni_nonce'], 'hdfz_alumni_save_meta' ) ) {
            return;
        }

        // 自动保存跳过
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // 权限校验
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // 保存各字段（输入净化）
        if ( isset( $_POST['author_name'] ) ) {
            update_post_meta( $post_id, 'author_name', sanitize_text_field( wp_unslash( $_POST['author_name'] ) ) );
        }
        if ( isset( $_POST['grad_year'] ) ) {
            $year = absint( $_POST['grad_year'] );
            if ( $year >= 2000 && $year <= 2100 ) {
                update_post_meta( $post_id, 'grad_year', $year );
            }
        }
        if ( isset( $_POST['major'] ) ) {
            update_post_meta( $post_id, 'major', sanitize_text_field( wp_unslash( $_POST['major'] ) ) );
        }
        if ( isset( $_POST['school'] ) ) {
            update_post_meta( $post_id, 'school', sanitize_text_field( wp_unslash( $_POST['school'] ) ) );
        }
        if ( isset( $_POST['tags'] ) ) {
            $tags_raw = wp_unslash( $_POST['tags'] );
            // 验证是否为合法 JSON 数组
            $decoded = json_decode( $tags_raw, true );
            if ( is_array( $decoded ) ) {
                $sanitized = array_map( 'sanitize_text_field', $decoded );
                update_post_meta( $post_id, 'tags', wp_json_encode( $sanitized ) );
            } else {
                // 非数组则按逗号分隔处理
                $parts = array_map( 'trim', explode( ',', $tags_raw ) );
                $sanitized = array_map( 'sanitize_text_field', array_filter( $parts ) );
                update_post_meta( $post_id, 'tags', wp_json_encode( $sanitized ) );
            }
        }
    }

    /**
     * 注册 REST API 字段，使 postmeta 在 REST 响应中可见。
     */
    public function register_rest_fields() {
        $fields = array( 'author_name', 'grad_year', 'major', 'school', 'tags' );

        foreach ( $fields as $field ) {
            register_rest_field(
                'hdfz_alumni',
                $field,
                array(
                    'get_callback'    => function( $post_arr ) use ( $field ) {
                        return get_post_meta( $post_arr['id'], $field, true );
                    },
                    'update_callback' => function( $value, $post ) use ( $field ) {
                        if ( 'tags' === $field ) {
                            $decoded = json_decode( $value, true );
                            if ( is_array( $decoded ) ) {
                                $sanitized = array_map( 'sanitize_text_field', $decoded );
                                update_post_meta( $post->ID, $field, wp_json_encode( $sanitized ) );
                            }
                        } elseif ( 'grad_year' === $field ) {
                            update_post_meta( $post->ID, $field, absint( $value ) );
                        } else {
                            update_post_meta( $post->ID, $field, sanitize_text_field( $value ) );
                        }
                    },
                    'schema' => array(
                        'type'        => ( 'grad_year' === $field ) ? 'integer' : 'string',
                        'description' => $field,
                        'context'     => array( 'view', 'edit' ),
                    ),
                )
            );
        }
    }
}
