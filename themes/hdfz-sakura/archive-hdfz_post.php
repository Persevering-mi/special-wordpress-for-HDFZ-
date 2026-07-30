<?php
/**
 * 稿件归档（校园墙帖子流）
 */
get_header();
$archive_link = get_post_type_archive_link('hdfz_post');
// 加 function_exists 守卫：hdfz-posts 插件未启用时使用空数组，避免 fatal
$cats = function_exists('hdfz_categories') ? hdfz_categories() : array();
?>
<div class="hdfz-posts" style="max-width:840px;margin:30px auto;padding:0 20px;">
  <h1 style="color:var(--hdfz-brand);">校园墙 · 稿件</h1>
  <p style="color:#666;">运营精选内容 · 登录后可评论</p>

  <div class="hdfz-cats" style="margin:16px 0;display:flex;flex-wrap:wrap;gap:8px;">
    <a href="<?php echo esc_url($archive_link); ?>" style="padding:6px 12px;border-radius:20px;background:#eee;text-decoration:none;color:#333;">全部</a>
    <?php foreach ($cats as $k => $v) : ?>
      <a href="<?php echo esc_url(add_query_arg('hdfz_category', $k, $archive_link)); ?>" style="padding:6px 12px;border-radius:20px;background:#eee;text-decoration:none;color:#333;"><?php echo $v; ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (have_posts()) : while (have_posts()) : the_post();
    $cat     = (int) get_post_meta(get_the_ID(), 'hdfz_category', true);
    $catname = $cats[$cat] ?? '其他';
  ?>
    <article style="border:1px solid #eee;border-radius:12px;padding:16px;margin-bottom:16px;background:#fff;">
      <h2 style="margin:0 0 8px;"><a href="<?php the_permalink(); ?>" style="color:var(--hdfz-brand);text-decoration:none;"><?php the_title(); ?></a></h2>
      <span style="font-size:12px;color:#fff;background:var(--hdfz-brand);padding:2px 8px;border-radius:10px;"><?php echo $catname; ?></span>
      <div style="margin-top:10px;color:#444;"><?php the_excerpt(); ?></div>
    </article>
  <?php endwhile; else : ?>
    <p>暂无稿件。</p>
  <?php endif; ?>

  <p style="text-align:center;"><a href="<?php echo esc_url(wp_login_url()); ?>" style="color:var(--hdfz-brand);">登录后可评论</a></p>
</div>
<?php get_footer(); ?>
