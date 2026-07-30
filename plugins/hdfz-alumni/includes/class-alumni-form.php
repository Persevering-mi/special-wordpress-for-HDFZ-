<?php
/**
 * 校友墙前端表单与短代码注册。
 *
 * 提供：
 * - 短代码 [hdfz_alumni_wall] 渲染校友墙页面（列表 + 筛选 + 发布 + 统计）
 * - 前端资源（CSS/JS）入队
 *
 * @package Hdfz_Alumni
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Hdfz_Alumni_Form {

    /**
     * 注册钩子。
     */
    public function register() {
        add_shortcode( 'hdfz_alumni_wall', array( $this, 'render_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * 入队前端 CSS/JS。
     */
    public function enqueue_assets() {
        // 仅在包含短代码的页面加载（通过全局标记判断）
        if ( ! apply_filters( 'hdfz_alumni_load_assets', false ) ) {
            // 检查全局标记
            global $post;
            if ( ! $post || ! has_shortcode( $post->post_content, 'hdfz_alumni_wall' ) ) {
                return;
            }
        }

        wp_enqueue_style(
            'hdfz-alumni',
            HDFZ_ALUMNI_URL . 'assets/css/alumni.css',
            array(),
            HDFZ_ALUMNI_VERSION
        );

        wp_enqueue_script(
            'hdfz-alumni',
            HDFZ_ALUMNI_URL . 'assets/js/alumni.js',
            array( 'jquery' ),
            HDFZ_ALUMNI_VERSION,
            true
        );

        // 传递数据给 JS
        wp_localize_script( 'hdfz-alumni', 'hdfzAlumni', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'hdfz_alumni_nonce' ),
            'restUrl' => rest_url( 'wp/v2/hdfz_alumni' ),
            'isLoggedIn' => is_user_logged_in() ? 1 : 0,
            'loginUrl'   => wp_login_url( get_permalink() ),
            'i18n' => array(
                'submitSuccess'  => '发布成功！',
                'submitError'    => '发布失败，请稍后重试。',
                'wordfilterHit'  => '内容包含违禁词，请修改后重新提交。',
                'loginRequired'  => '请先登录后查看校友墙。',
                'loading'        => '加载中...',
                'noResults'      => '暂无校友寄语。',
            ),
        ) );
    }

    /**
     * 渲染 [hdfz_alumni_wall] 短代码。
     *
     * @param array $atts 短代码属性。
     * @return string HTML 内容。
     */
    public function render_shortcode( $atts ) {
        // 纯展示口径：对所有访客开放（第一阶段）

        // 渲染完整校友墙
        ob_start();
        ?>
        <div class="hdfz-alumni-wall" id="hdfz-alumni-wall">

            <!-- 顶部操作栏：搜索放右上角 -->
            <div class="hdfz-alumni-header">
                <div class="hdfz-alumni-actions">
                    <div class="hdfz-alumni-search">
                        <i class="dashicons dashicons-search"></i>
                        <input type="text" id="hdfz-alumni-keyword" placeholder="搜索姓名 / 专业 / 寄语…">
                    </div>
                </div>
            </div>

            <!-- 筛选栏 -->
            <div class="hdfz-alumni-filters">
                <div class="hdfz-alumni-filter-group">
                    <label for="hdfz-filter-major">专业：</label>
                    <select id="hdfz-filter-major" class="hdfz-alumni-select">
                        <option value="">全部专业</option>
                    </select>
                </div>
                <div class="hdfz-alumni-filter-group">
                    <label for="hdfz-filter-year">毕业年份：</label>
                    <select id="hdfz-filter-year" class="hdfz-alumni-select">
                        <option value="">全部年份</option>
                    </select>
                </div>
            </div>

            <!-- 校友寄语列表 -->
            <div class="hdfz-alumni-list" id="hdfz-alumni-list">
                <div class="hdfz-alumni-loading">
                    <span class="spinner is-active" style="float:none;"></span> 加载中...
                </div>
            </div>

        </div>
        <?php
        return ob_get_clean();
    }
}
