<?php
/**
 * Template Name: 校园墙首页
 * Description: 投稿卡片流首页，展示所有墙的稿件。
 */

get_header();

// 当前筛选的墙（默认综合投稿）
$current_wall = sanitize_text_field($_GET['wall'] ?? 'general');
// 加 function_exists 守卫：hdfz-posts 插件未启用时使用空数组，避免 fatal
$wall_groups = function_exists('hdfz_wall_groups') ? hdfz_wall_groups() : array();

// 查询稿件（置顶优先）
$paged = max(1, get_query_var('paged'));
$args = array(
    'post_type'      => 'hdfz_post',
    'post_status'    => 'publish',
    'posts_per_page' => 12,
    'paged'          => $paged,
    'meta_query'     => array(
        'relation' => 'OR',
        'sticky_clause' => array(
            'key'   => 'hdfz_sticky',
            'value' => '1',
        ),
        'no_sticky' => array(
            'key'     => 'hdfz_sticky',
            'compare' => 'NOT EXISTS',
        ),
    ),
    'orderby' => array(
        'sticky_clause' => 'DESC',
        'date'          => 'DESC',
    ),
);
if ($current_wall && $current_wall !== 'general' && isset($wall_groups[$current_wall])) {
    $args['tax_query'] = array(array(
        'taxonomy' => 'hdfz_wall',
        'field'    => 'slug',
        'terms'    => $current_wall,
    ));
}
$query = new WP_Query($args);
?>

<div id="primary" class="content-area hdfz-homepage">
    <main id="main" class="site-main" role="main">

        <section class="hdfz-hero">
            <h1 class="hdfz-hero-title">海大附中校园墙</h1>
            <p class="hdfz-hero-desc">学生试运营 · 与学校无关 · 投稿展示平台</p>
        </section>

        <nav class="hdfz-wall-filter">
            <?php foreach ($wall_groups as $slug => $name) : ?>
                <?php
                // 立里墙·校友墙使用独立页面 hdfz_alumni CPT，其他墙走普通 CPT + tax_query
                $filter_url = ($slug === 'alumni') ? home_url('/alumni-wall/') : add_query_arg('wall', $slug, home_url('/'));
                ?>
                <a href="<?php echo esc_url($filter_url); ?>" class="<?php echo $current_wall === $slug ? 'active' : ''; ?>">
                    <?php echo esc_html($name); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($query->have_posts()) : ?>
            <div class="hdfz-posts-grid">
                <?php while ($query->have_posts()) : $query->the_post(); ?>
                    <?php
                    $post_id = get_the_ID();
                    $author_name  = get_post_meta($post_id, 'hdfz_author_name', true) ?: '匿名投稿';
                    $author_avatar = get_post_meta($post_id, 'hdfz_author_avatar', true) ?: get_stylesheet_directory_uri() . '/assets/images/avatar.png';
                    $terms = get_the_terms($post_id, 'hdfz_wall');
                    $wall_name = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : '普通投稿';
                    $wall_slug = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->slug : '';
                    $thumb = get_the_post_thumbnail_url($post_id, 'medium_large');
                    ?>
                    <article class="hdfz-post-card">
                        <a href="<?php the_permalink(); ?>" class="hdfz-card-link">
                            <div class="hdfz-card-image">
                                <?php if ($thumb) : ?>
                                    <img src="<?php echo esc_url($thumb); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                                <?php else : ?>
                                    <div class="hdfz-card-image-placeholder">
                                        <i class="fa-regular fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <?php
                                $wall_icons = array(
                                    'literature' => 'fa-pen-nib',
                                    'alumni'     => 'fa-graduation-cap',
                                    'lost-found' => 'fa-magnifying-glass-location',
                                    'general'    => 'fa-bullhorn',
                                    'club'       => 'fa-people-group',
                                );
                                $wall_icon = isset($wall_icons[$wall_slug]) ? $wall_icons[$wall_slug] : 'fa-layer-group';
                                ?>
                                <span class="hdfz-card-wall-tag"><i class="fa-solid <?php echo esc_attr($wall_icon); ?>"></i><?php echo esc_html($wall_name); ?></span>
                                <?php if (get_post_meta($post_id, 'hdfz_sticky', true)) : ?>
                                    <span class="hdfz-card-sticky">置顶</span>
                                <?php endif; ?>
                            </div>
                            <div class="hdfz-card-body">
                                <h2 class="hdfz-card-title"><?php the_title(); ?></h2>
                                <p class="hdfz-card-excerpt"><?php echo esc_html(wp_trim_words(get_the_content(), 55, '…')); ?></p>
                                <div class="hdfz-card-footer">
                                    <span class="hdfz-card-author">
                                        <img src="<?php echo esc_url($author_avatar); ?>" alt="" class="hdfz-card-author-avatar">
                                        <span class="hdfz-card-author-name"><?php echo esc_html($author_name); ?></span>
                                    </span>
                                    <time class="hdfz-card-time" datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date('Y-m-d'); ?></time>
                                </div>
                            </div>
                        </a>
                    </article>
                <?php endwhile; ?>
            </div>

            <nav class="hdfz-pagination">
                <?php
                echo paginate_links(array(
                    'total'     => $query->max_num_pages,
                    'current'   => $paged,
                    'prev_text' => '<i class="fa-solid fa-angle-left"></i> 上一页',
                    'next_text' => '下一页 <i class="fa-solid fa-angle-right"></i>',
                    'format'    => '?paged=%#%',
                    'add_args'  => $current_wall ? array('wall' => $current_wall) : array(),
                ));
                ?>
            </nav>

        <?php else : ?>
            <div class="hdfz-empty-state">
                <i class="fa-regular fa-folder-open"></i>
                <p>这里还没有投稿，稍后再来看看吧～</p>
            </div>
        <?php endif; ?>

        <?php wp_reset_postdata(); ?>

    </main>
</div>

<?php get_footer(); ?>
