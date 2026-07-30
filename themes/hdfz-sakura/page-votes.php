<?php
/**
 * Template Name: 投票
 * 校园墙第一阶段：投票列表 + 发起投票（需登录）+ 可嵌入稿件
 */
get_header();
?>
<style>
  .hdfz-votes-wrap { max-width: 760px; margin: 40px auto; padding: 0 20px; }
  .hdfz-votes-filter { display: flex; gap: 16px; margin: 20px 0; flex-wrap: wrap; }
  .hdfz-votes-filter select { padding: 8px; border: 1px solid #ccc; border-radius: 8px; }
  #hdfz-votes-list { margin-bottom: 20px; }
  .hdfz-vote-card { border: 1px solid #eee; border-radius: 12px; padding: 16px; margin: 14px 0; }
  .hdfz-vote-card-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
  .hdfz-vote-tag { font-size: 12px; color: #888; white-space: nowrap; }
  .hdfz-vote-open { margin-top: 10px; padding: 8px 16px; border: none; background: var(--hdfz-brand); color: #fff; border-radius: 8px; cursor: pointer; }
  .hdfz-vote-opts { list-style: none; padding: 0; margin: 10px 0; }
  .hdfz-opt { position: relative; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; margin: 8px 0; cursor: pointer; overflow: hidden; transition: .15s; }
  .hdfz-opt:hover { border-color: var(--hdfz-brand); }
  .hdfz-opt.voted { border-color: var(--hdfz-brand); background: rgba(43,108,176,.06); }
  .hdfz-opt.picked { border-color: var(--hdfz-brand); background: rgba(43,108,176,.12); }
  .hdfz-bar { position: absolute; left: 0; top: 0; bottom: 0; background: rgba(43,108,176,.15); z-index: 0; transition: width .4s; }
  .hdfz-opt-label, .hdfz-opt-pct { position: relative; z-index: 1; }
  .hdfz-opt-pct { float: right; color: #666; font-size: 13px; }
  .hdfz-vote-meta { color: #888; font-size: 13px; }
  .hdfz-vote-hint, .hdfz-voted-tip { color: #666; font-size: 13px; margin: 8px 0 0; }
  .hdfz-vote-login a { color: var(--hdfz-brand); }
</style>

<div class="hdfz-votes-wrap">
  <h1 style="text-align:center;color:var(--hdfz-brand);">校园墙投票</h1>
  <p style="text-align:center;color:#666;">发起投票 · 参与投票 · 看看大家怎么选</p>

  <div class="hdfz-votes-filter">
    <label>状态
      <select id="hdfz-filter-status">
        <option value="all">全部</option>
        <option value="active">进行中</option>
        <option value="ended">已结束</option>
      </select>
    </label>
    <label>排序
      <select id="hdfz-filter-sort">
        <option value="latest">最新</option>
        <option value="hot">最热</option>
        <option value="ending">即将截止</option>
      </select>
    </label>
  </div>

  <div id="hdfz-votes-list"></div>

  <?php if (current_user_can('edit_posts')) : ?>
  <div class="hdfz-vote-create-box" style="margin-top:40px;border-top:1px solid #eee;padding-top:20px;text-align:center;">
    <p style="color:#888;font-size:13px;">运营人员可前往后台发起投票。</p>
    <a href="<?php echo esc_url(admin_url('post-new.php?post_type=hdfz_vote')); ?>" target="_blank" style="display:inline-block;padding:12px 24px;background:var(--hdfz-brand);color:#fff;border-radius:8px;text-decoration:none;">去后台发起投票</a>
  </div>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
