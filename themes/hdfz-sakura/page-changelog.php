<?php
/**
 * Template Name: 版本更新
 * 校园墙版本更新页（/changelog）—— 显示 hdfz_changelog CPT 帖子
 */
get_header();
$changelogs = get_posts(array(
    'post_type'      => 'hdfz_changelog',
    'post_status'    => 'publish',
    'posts_per_page' => 50,
    'orderby'        => 'date',
    'order'          => 'DESC',
));
?>
<div class="hdfz-changelog" style="max-width:900px;margin:30px auto;padding:0 20px;">
  <h1 style="color:var(--hdfz-brand);">版本更新</h1>

  <?php if (current_user_can('edit_posts')) : ?>
    <p style="margin:16px 0;">
      <a href="<?php echo esc_url(admin_url('post-new.php?post_type=hdfz_changelog')); ?>" class="button button-primary" style="background:#1B4F8C;border-color:#1B4F8C;color:#fff;padding:8px 18px;border-radius:8px;text-decoration:none;display:inline-block;">+ 发布新版本</a>
    </p>
  <?php endif; ?>

  <?php if (empty($changelogs)) : ?>
    <p style="background:#fff;border:1px solid #eee;border-radius:12px;padding:24px;text-align:center;color:#888;">暂无版本更新记录</p>
  <?php else : ?>
    <?php foreach ($changelogs as $c) : ?>
      <div style="background:#fff;border:1px solid #eee;border-radius:12px;padding:20px;margin-bottom:16px;">
        <h2 style="margin:0 0 8px;color:var(--hdfz-brand);"><?php echo esc_html($c->post_title); ?></h2>
        <p style="color:#999;font-size:12px;margin:0 0 12px;"><?php echo esc_html(get_the_date('Y-m-d H:i', $c)); ?></p>
        <div style="color:#333;line-height:1.7;"><?php echo apply_filters('the_content', $c->post_content); ?></div>
        <?php if (current_user_can('edit_post', $c->ID)) : ?>
          <p style="margin-top:12px;border-top:1px dashed #eee;padding-top:8px;">
            <a href="<?php echo esc_url(get_edit_post_link($c->ID)); ?>" style="color:#1B4F8C;font-size:13px;">编辑此版本</a>
          </p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
