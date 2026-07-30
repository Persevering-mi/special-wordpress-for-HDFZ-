<?php
/**
 * 稿件详情（无评论）
 */
get_header();
while (have_posts()) : the_post();
    $post_id = get_the_ID();
    $terms = get_the_terms($post_id, 'hdfz_wall');
    $wall_name = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : '普通投稿';
    $cat     = (int) get_post_meta($post_id, 'hdfz_category', true);
    $catname = hdfz_categories()[$cat] ?? '其他';
    $author_name  = get_post_meta($post_id, 'hdfz_author_name', true) ?: '匿名投稿';
    $author_avatar = get_post_meta($post_id, 'hdfz_author_avatar', true) ?: get_stylesheet_directory_uri() . '/assets/images/avatar.png';
?>
<div class="hdfz-single" style="max-width:840px;margin:30px auto;padding:0 20px;">
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
    <span style="font-size:12px;color:#fff;background:#1B4F8C;padding:2px 8px;border-radius:10px;"><?php echo esc_html($wall_name); ?></span>
    <span style="font-size:12px;color:#fff;background:var(--hdfz-brand);padding:2px 8px;border-radius:10px;"><?php echo esc_html($catname); ?></span>
  </div>
  <h1 style="color:#1B4F8C;"><?php the_title(); ?></h1>
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;color:#666;font-size:13px;">
    <img src="<?php echo esc_url($author_avatar); ?>" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
    <span><?php echo esc_html($author_name); ?></span>
    <span><?php echo get_the_date('Y-m-d'); ?></span>
  </div>
  <div class="entry-content"><?php the_content(); ?></div>
</div>
<?php endwhile; ?>
<?php get_footer(); ?>
