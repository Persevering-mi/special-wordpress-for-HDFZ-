<?php
/**
 * 校友墙 REST / AJAX API 端点。
 *
 * 提供：
 * - GET  REST  /wp-json/wp/v2/hdfz_alumni        浏览（需登录，支持筛选）
 * - POST AJAX  hdfz_submit_alumni                  发布（需登录，违禁词检测）
 * - GET  AJAX  hdfz_alumni_stats                   统计（需登录，按专业/年份聚合）
 *
 * @package Hdfz_Alumni
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Hdfz_Alumni_API {

    /**
     * 注册所有 API 钩子。
     */
    public function register() {
        // AJAX 端点：校友墙列表（纯展示，完全公开）
        add_action( 'wp_ajax_hdfz_alumni_list',        array( $this, 'handle_list' ) );
        add_action( 'wp_ajax_nopriv_hdfz_alumni_list', array( $this, 'handle_list' ) );
    }

    /* ── AJAX: 校友墙列表 ─────────────────────────── */

    /**
     * 处理 hdfz_alumni_list AJAX 请求。
     * 返回已发布校友寄语列表，含自定义字段，纯展示无需登录。
     */
    public function handle_list() {
        // 校友墙已完全公开，无需 nonce 校验

        $args = array(
            'post_type'      => 'hdfz_alumni',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $query = new WP_Query( $args );
        $posts = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id = get_the_ID();
                $posts[] = array(
                    'id'          => $post_id,
                    'author_name' => get_post_meta( $post_id, 'author_name', true ),
                    'school'      => get_post_meta( $post_id, 'school', true ),
                    'grad_year'   => get_post_meta( $post_id, 'grad_year', true ),
                    'major'       => get_post_meta( $post_id, 'major', true ),
                    'tags'        => get_post_meta( $post_id, 'tags', true ),
                    'content'     => array( 'rendered' => apply_filters( 'the_content', get_the_content() ) ),
                );
            }
            wp_reset_postdata();
        }

        wp_send_json_success( array( 'posts' => $posts ) );
    }
}
