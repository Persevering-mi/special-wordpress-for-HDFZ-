<?php
/**
 * The template for displaying the footer.
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package Sakura
 */

$reception_background = iro_opt('reception_background');
?>
  </div><!-- #content -->
</div><!-- #page Pjax container-->
  <footer id="colophon" class="site-footer" role="contentinfo">
    <div class="site-info" theme-info="Sakurairo v<?php echo esc_html(IRO_VERSION); ?>">
      <div class="img-preload" style="display:none">
        <img alt="loading_svg" src="<?php echo esc_url(iro_opt('load_nextpage_svg')); ?>">
      </div>
      <div class="footer-content">
          <?php if (iro_opt('footer_yiyan')): ?>
            <p id="footer_yiyan" class="hitokoto"></p>
          <?php endif; ?>
          <p class="footer_info">Copyright &copy; <?php echo esc_html(date('Y')); ?> HDFZ校园墙 · 学生试运营，与学校无关</p>
            <?php if (iro_opt('footer_load_occupancy', 'true')): ?>
              <p class="site-stats">
                <?php printf(
                  esc_html__('Load Time %.3f seconds | %d Query | RAM Usage %.2f MB ', 'sakurairo'),
                  timer_stop(0, 3), get_num_queries(), memory_get_peak_usage() / 1024 / 1024
                ); ?>
              </p>
          <?php endif; ?>
          
          <?php if (iro_opt('footer_upyun', 'true')): ?>
            <p class="cdn-provider">
              <span>本网站由</span>
              <a href="https://www.upyun.com/?utm_source=lianmeng&utm_medium=referral" target="_blank">
                <img alt="upyun-logo" src="https://s.nmxc.ltd/sakurairo_vision/@3.0/options/upyun_logo.webp" />
              </a>
              <span>提供 CDN 加速 / 云存储 服务</span>
            </p>
          <?php endif; ?>
        </div>
      
      <div class="theme-info hdfz-theme-info">
        <div class="hdfz-footer-logo">
          <img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/avatar.png'); ?>" alt="HDFZ校园墙" width="30" height="30">
        </div>
        <span>HDFZ校园墙 · 学生独立运营</span>
      </div>
    </div><!-- .site-info -->
  </footer><!-- #colophon -->
  </section><!-- #section -->

  <!-- search start -->
  <form class="js-search search-form search-form--modal" method="get" action="<?php echo esc_url(home_url()); ?>" role="search">
    <div class="search-form__inner">
      <?php if (iro_opt('live_search')): ?>
        <div class="micro">
          <input id="search-input" class="text-input" type="search" name="s" placeholder="<?php esc_attr_e('Want to find something?', 'sakurairo'); ?>" required>
        </div>
        <div class="ins-section-wrapper">
          <a id="Ty" href="#"></a>
          <div class="ins-section-container" id="PostlistBox"></div>
        </div>
      <?php else: ?>
        <div class="micro">
          <p class="micro mb-"><?php esc_html_e('Want to find something?', 'sakurairo'); ?></p>
          <input class="text-input" type="search" name="s" placeholder="<?php esc_attr_e('Search', 'sakurairo'); ?>" required>
        </div>
      <?php endif; ?>
    </div>
    <div class="search_close"></div>
  </form>
  <!-- search end -->
<?php wp_footer(); ?>
<div class="skin-menu no-select">
  <?php if (iro_opt('sakura_widget')): ?>
    <aside id="iro-widget" class="widget-area" role="complementary">
      <div class="sakura_widget">
        <?php if (function_exists('dynamic_sidebar') && dynamic_sidebar('sakura_widget')): endif; ?>
      </div>
    </aside>
  <?php endif; ?>
  <div class="theme-controls row-container">
    <?php if (iro_opt('widget_daynight', 'true')): ?>
      <ul class="menu-list">
        <li id="white-bg" title="<?php esc_attr_e('Light Mode', 'sakurairo'); ?>">
          <i class="fa-regular fa-sun"></i>
        </li><!--Default-->
        <li id="dark-bg" title="<?php esc_attr_e('Dark Mode', 'sakurairo'); ?>">
          <i class="fa-regular fa-moon"></i>
        </li><!--Night-->
      </ul>
    <?php endif; ?>
    <?php if (is_array($reception_background) && array_search(1, $reception_background) !== false): ?>
      <ul class="menu-list" title="<?php esc_attr_e('Toggle Page Background Image', 'sakurairo'); ?>">
        <?php
        $bgIcons = [
          ['heart_shaped', 'fa-regular fa-heart', 'diy1-bg'],
          ['star_shaped', 'fa-regular fa-star', 'diy2-bg'],
          ['square_shaped', 'fa-brands fa-delicious', 'diy3-bg'],
          ['lemon_shaped', 'fa-regular fa-lemon', 'diy4-bg']
        ];
        
        foreach ($bgIcons as $bgIcon) {
          if ($reception_background[$bgIcon[0]] == '1') {
            echo '<li id="' . esc_attr($bgIcon[2]) . '">';
            echo '<i class="' . esc_attr($bgIcon[1]) . '"></i>';
            echo '</li>';
          }
        }
        ?>
      </ul>
    <?php endif; ?>
    <?php if (iro_opt('widget_font', 'true')): ?>  
      <div class="font-family-controls row-container">
        <button type="button" class="control-btn-serif selected" title="<?php esc_attr_e('Switch To Font A', 'sakurairo'); ?>" data-name="serif">
          <i class="fa-solid fa-font fa-lg"></i>
        </button>
        <button type="button" class="control-btn-sans-serif" title="<?php esc_attr_e('Switch To Font B', 'sakurairo'); ?>" data-name="sans-serif">
          <i class="fa-solid fa-bold fa-lg"></i>
        </button>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php if (iro_opt('aplayer_server') != 'off'): ?>
  <div id="aplayer-float" style="z-index: 100;" class="aplayer"
    data-id="<?php echo esc_attr(iro_opt('aplayer_playlistid', '')); ?>"
    data-server="<?php echo esc_attr(iro_opt('aplayer_server')); ?>"
    data-preload="<?php echo esc_attr(iro_opt('aplayer_preload')); ?>"
    data-type="playlist"
    data-fixed="true"
    data-order="<?php echo esc_attr(iro_opt('aplayer_order')); ?>"
    data-volume="<?php echo esc_attr(iro_opt('aplayer_volume', '')); ?>"
    data-theme="<?php echo esc_attr(iro_opt('theme_skin')); ?>">
  </div>
<?php endif; ?>

<?php echo iro_opt('footer_addition', ''); ?>
</body>
<?php if (iro_opt("reception_background_blur",false)): // 使用独立遮罩，防止大面积子元素fixed等定位方式失效?>
  <div class="background_blur current_blur"></div>
  <style>
    .background_blur {
      position: fixed;
      top: 0;
      left: 0;
      height: 100vh;
      width: 100vw;
      transition: none;
      pointer-events: none;
      z-index: 0;
    }
    .current_blur {
      -webkit-backdrop-filter: saturate(120%) blur(8px);
      backdrop-filter: saturate(120%) blur(8px);
    }
  </style>
  <?php //site wrapper会被pjax刷新导致目标丢失，所以放function?>
    <script>
      let blur_object_on_page = document.querySelector(".background_blur");
      function switch_blur_object (){
        let blur_object_at_home = document.querySelector(".site.wrapper");
        if (_iro.land_at_home) {
          blur_object_on_page.classList.remove("current_blur");
          blur_object_at_home.classList.add("current_blur");
        } else {
          blur_object_on_page.classList.add("current_blur");
          blur_object_at_home.classList.remove("current_blur");
        }
      }
      switch_blur_object();
      document.addEventListener("pjax:complete",switch_blur_object);
    </script>
<?php endif; ?>
<!-- Particles动效 -->
<?php if (iro_opt('particles_effects', 'true')): ?>
  <style>
    #particles-js {
      width: 100%;
      height: 100%;
      position: fixed;
      left: 0;
      right: 0;
      top: 0;
      bottom: 0;
      z-index: 0;
    }
    #main-container {
      position: relative;
      z-index: 1;
    }
  </style>
  <div id="particles-js"></div>
  <script type="application/json" id="particles-js-cfg"><?php echo iro_opt('particles_json', ''); ?></script>
  <?php endif; ?>
</html>