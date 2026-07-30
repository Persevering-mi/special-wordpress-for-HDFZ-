<?php

/**
 * The header for our theme.
 *
 * This is a child-theme override of Sakurairo header.php.
 * Only the user-menu section is customized; everything else is inherited.
 *
 * @package Sakurairo
 */

// Prevent direct access to the file
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

function use_customize_data() { // 模版中加载，解决其他位置获取不到临时值的问题
    $persistent_options = get_theme_mod( 'iro_options', [] );
    $mapping = get_theme_mod( 'iro_options_map', [] );

    foreach ( $mapping as $setting_id => $map ) {
        $preview_value = get_theme_mod( $setting_id, null );
        if ( null !== $preview_value ) {
            $iro_key = isset( $map['iro_key'] ) ? $map['iro_key'] : $setting_id;
            $iro_subkey = isset( $map['iro_subkey'] ) ? $map['iro_subkey'] : '';
            if ( $iro_subkey ) {
                if ( ! isset( $persistent_options[ $iro_key ] ) || ! is_array( $persistent_options[ $iro_key ] ) ) {
                    $persistent_options[ $iro_key ] = [];
                }
                $persistent_options[ $iro_key ][ $iro_subkey ] = $preview_value;
            } else {
                $persistent_options[ $iro_key ] = $preview_value;
            }
        }
    }
    set_theme_mod( 'iro_options', $persistent_options );
}
if ( is_customize_preview() ) { use_customize_data(); } //预览模式将临时值写入theme_mod中的iro_options

$core_lib_basepath = iro_opt('core_library_basepath') ? get_template_directory_uri() : (iro_opt('lib_cdn_path', 'https://fastly.jsdelivr.net/gh/mirai-mamori/Sakurairo@') . IRO_VERSION);
$nav_text_logo = iro_opt('nav_text_logo');
$vision_resource_basepath = iro_opt('vision_resource_basepath');
header('X-Frame-Options: SAMEORIGIN');
?>
<!DOCTYPE html>
<!--
            ◢＼　 ☆　　 ／◣
           ∕　　﹨　╰╮∕　　﹨
           ▏　　～～′′～～ 　｜
           ﹨／　　　　　　 　＼∕
           ∕ 　　●　　　 ●　＼
        ＝＝　○　∴·╰╯　∴　○　＝＝
           ╭──╮　　　　　╭──╮
  ╔═ ∪∪∪═Mashiro&Hitomi═∪∪∪═╗
-->
<html <?php language_attributes(); ?>>

<head>
    <meta name="theme-color"  content="<?php echo iro_opt('theme_skin'); ?>">
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" name="viewport">

    <!-- 优化资源加载 -->
    <meta http-equiv="x-dns-prefetch-control" content="on">
    <link rel="preconnect" href="https://<?= esc_attr(iro_opt('gfonts_api', 'fonts.googleapis.com')); ?>">
    <link rel="preconnect" href="https://s4.zstatic.net" crossorigin>

    <link rel="preload" href="<?php echo (iro_opt('fontawesome_source','https://s4.zstatic.net/ajax/libs/font-awesome/6.7.2/css/all.min.css') ?? 'https://s4.zstatic.net/ajax/libs/font-awesome/6.7.2/css/all.min.css')?>" as="style">
    <link rel="stylesheet" href="<?php echo (iro_opt('fontawesome_source','https://s4.zstatic.net/ajax/libs/font-awesome/6.7.2/css/all.min.css') ?? 'https://s4.zstatic.net/ajax/libs/font-awesome/6.7.2/css/all.min.css')?>" type="text/css" media="all" />

    <?php $hdfz_favicon = get_stylesheet_directory_uri() . '/assets/images/avatar.png'; ?>
    <link rel="shortcut icon" href="<?= esc_url($hdfz_favicon); ?>" />
    <link rel="icon" type="image/png" href="<?= esc_url($hdfz_favicon); ?>" />
    <link rel="apple-touch-icon" href="<?= esc_url($hdfz_favicon); ?>" />

    <?php wp_head(); ?>
    <link rel="alternate" type="application/rss+xml" title="<?php bloginfo('name'); ?>｜<?php bloginfo('description'); ?>" href="<?php bloginfo('rss2_url'); ?>" />

    <link rel="preload" as="style" href="https://<?= esc_attr(iro_opt('gfonts_api', 'fonts.googleapis.com')); ?>/css?family=Noto+Serif+SC|Noto+Sans+SC|Fira+Code<?= esc_attr(iro_opt('gfonts_add_name')); ?>&display=swap">
    <link rel="stylesheet" href="https://<?= esc_attr(iro_opt('gfonts_api', 'fonts.googleapis.com')); ?>/css?family=Noto+Serif+SC|Noto+Sans+SC|Fira+Code<?= esc_attr(iro_opt('gfonts_add_name')); ?>&display=swap" media="all">
    <?php if (iro_opt('google_analytics_id')) : ?>
        <!-- Global site tag (gtag.js) - Google Analytics -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc_attr(iro_opt('google_analytics_id')); ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];

            function gtag() {
                dataLayer.push(arguments)
            }
            gtag('js', new Date());
            gtag('config', '<?= esc_attr(iro_opt('google_analytics_id')); ?>');
        </script>
    <?php endif; ?>
    <?= iro_opt("site_header_insert"); ?>

    <?php if (iro_opt('poi_pjax')) {
        $script_leep_loading_list = iro_opt("pjax_keep_loading");
        if (strlen($script_leep_loading_list) > 0) :
    ?>
            <script>
                const srcs = `<?php echo iro_opt("pjax_keep_loading"); ?>`;
                document.addEventListener("pjax:complete", () => {
                    srcs.split(/[\n,]+/).forEach(path => {
                        path = path.trim();
                        if (!path) return;
                        if (path.endsWith('.js')) {
                            const script = document.createElement('script');
                            script.src = path;
                            script.async = true;
                            document.body.appendChild(script);
                        } else if (path.endsWith('.css')) {
                            const style = document.createElement('link');
                            style.rel = 'stylesheet';
                            style.href = path;
                            document.head.appendChild(style);
                        }
                    })
                });
            </script>
    <?php endif;
    } ?>

    <!--WordPress 脚注仅在本页内跳转-->
    <script  type="text/javascript" defer>
    document.addEventListener('DOMContentLoaded', function () {
        // Ensure all footnote links jump within the same page
        document.querySelectorAll('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                // Prevent default behavior if unnecessary
                event.preventDefault();
                // Find the target element
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                // Scroll to the target element
                targetElement.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    });
	</script>
    <script src="<?= $core_lib_basepath . '/js/nav.js' ?>" defer></script>

    <!-- HDFZ 自定义 PJAX：用原生 fetch + History API 实现无刷新跳转 -->
    <!-- 接管左侧栏 / 移动端菜单 / 页面内 .hdfz-pjax 链接，不依赖 Sakurairo 的 PJAX -->
    <script type="text/javascript">
    (function () {
        // PJAX 容器：实际承载新页面内容的元素
        var PJAX_CONTAINER_SELECTOR = '#page';
        // 触发 PJAX 的链接选择器
        var PJAX_LINK_SELECTOR = '.hdfz-sidebar-menu a, .hdfz-sb-item[onclick], a.hdfz-pjax';
        // 不走 PJAX 的链接特征（外部、新窗口、退出登录等）
        function shouldSkip(url) {
            if (!url) return true;
            if (url.indexOf('#') === 0) return true;              // 锚点
            if (url.indexOf('javascript:') === 0) return true;    // JS 伪协议
            if (url.indexOf('wp-login.php') !== -1) return true;  // 登录页
            if (url.indexOf('wp-admin') !== -1) return true;       // 后台
            if (url.indexOf('action=logout') !== -1) return true;  // 退出
            if (url.indexOf('redirect_to') !== -1) return true;   // 含重定向
            // 跨域链接
            try {
                var u = new URL(url, window.location.href);
                if (u.origin !== window.location.origin) return true;
            } catch (e) { return true; }
            return false;
        }

        // 从完整 HTML 字符串中抽取容器内容
        function extractContainer(html, url) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            // 同步新页面的 <title>
            var newTitle = doc.querySelector('title');
            if (newTitle) document.title = newTitle.textContent;
            // 同步 body class（用于深色模式、页面类型等）
            var newBody = doc.querySelector('body');
            if (newBody) document.body.className = newBody.className;
            var newContainer = doc.querySelector(PJAX_CONTAINER_SELECTOR);
            return newContainer ? newContainer.innerHTML : null;
        }

        // 跳转动画：淡出 → 替换 → 淡入
        function fadeOut(cb) {
            var c = document.querySelector(PJAX_CONTAINER_SELECTOR);
            if (!c) { cb(); return; }
            c.style.transition = 'opacity 0.18s ease';
            c.style.opacity = '0';
            setTimeout(cb, 180);
        }
        function fadeIn() {
            var c = document.querySelector(PJAX_CONTAINER_SELECTOR);
            if (!c) return;
            c.style.opacity = '0';
            requestAnimationFrame(function () {
                c.style.transition = 'opacity 0.22s ease';
                c.style.opacity = '1';
                // 动画完成后清理 transition，避免影响后续交互
                setTimeout(function () { c.style.transition = ''; }, 250);
            });
        }

        // 根据 URL 计算当前激活的侧边栏 key
        function computeActiveKey(url) {
            try {
                var u = new URL(url, window.location.origin);
                var p = u.pathname.replace(/\/+$/, '');
                var wall = u.searchParams.get('wall');
                if (wall) return wall;
                if (p.indexOf('alumni-wall') !== -1) return 'alumni-wall';
                if (p.indexOf('changelog') !== -1) return 'changelog';
                if (p === '' || p === '/') return 'general';
            } catch (e) {}
            return '';
        }

        // 同步桌面端 + 移动端侧边栏的高亮状态
        function updateSidebarActive(url) {
            var key = computeActiveKey(url);

            // 桌面端：<nav class="hdfz-sidebar-menu"> 下 li.current-menu-item
            document.querySelectorAll('.hdfz-sidebar-menu .hdfz-menu-list > li').forEach(function (li) {
                var a = li.querySelector('a');
                if (!a) { return; }
                var href = a.getAttribute('href') || '';
                var match = false;
                if (key === 'general' && (href.indexOf('wall=general') !== -1 || (href.indexOf('wall=') === -1 && href.replace(/\/+$/, '').indexOf('?') === -1 && new URL(href, window.location.origin).pathname.replace(/\/+$/, '') === ''))) {
                    match = true;
                } else if (key !== 'general' && href.indexOf('wall=' + key) !== -1) {
                    match = true;
                } else if (key === 'alumni-wall' && href.indexOf('alumni-wall') !== -1) {
                    match = true;
                } else if (key === 'changelog' && href.indexOf('changelog') !== -1) {
                    match = true;
                }
                if (match) {
                    li.classList.add('current-menu-item');
                } else {
                    li.classList.remove('current-menu-item');
                }
            });

            // 移动端：<div class="hdfz-sb-menu"> 下 .hdfz-sb-item.sb-active
            // 优先用 dataset.hdfzUrl（bindLinks 后 onclick 会被移除），fallback 到 onclick
            document.querySelectorAll('.hdfz-sb-menu .hdfz-sb-item').forEach(function (item) {
                var src = item.dataset.hdfzUrl || item.getAttribute('onclick') || '';
                var match = false;
                if (key === 'general' && src.indexOf('wall=general') !== -1) {
                    match = true;
                } else if (key !== 'general' && src.indexOf('wall=' + key) !== -1) {
                    match = true;
                } else if (key === 'alumni-wall' && src.indexOf('alumni-wall') !== -1) {
                    match = true;
                } else if (key === 'changelog' && src.indexOf('changelog') !== -1) {
                    match = true;
                }
                if (match) {
                    item.classList.add('sb-active');
                } else {
                    item.classList.remove('sb-active');
                }
            });
        }

        // 核心：执行一次 PJAX 跳转
        function pjaxNavigate(url, isPush) {
            fadeOut(function () {
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.text();
                    })
                    .then(function (html) {
                        var content = extractContainer(html, url);
                        if (content === null) {
                            // 抽取失败，降级为整页跳转
                            window.location.href = url;
                            return;
                        }
                        var c = document.querySelector(PJAX_CONTAINER_SELECTOR);
                        if (c) c.innerHTML = content;
                        if (isPush) {
                            history.pushState({ pjax: true, url: url }, '', url);
                        }
                        // 滚到顶部（PJAX 完成后）
                        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
                        // 淡入
                        fadeIn();
                        // 同步侧边栏高亮（侧边栏在 #page 之外，不会被替换，需手动更新）
                        updateSidebarActive(url);
                        // 重新绑定链接（新内容里的也要能触发 PJAX）
                        bindLinks();
                        // 通知其他脚本（兼容 Sakurairo 监听 pjax:complete 的代码）
                        try {
                            document.dispatchEvent(new CustomEvent('pjax:complete'));
                        } catch (e) {}
                        // 重新执行新页面里的 inline script（如有）
                        reexecuteInlineScripts(c);
                    })
                    .catch(function (err) {
                        console.warn('[HDFZ PJAX] 失败，降级整页跳转:', err);
                        window.location.href = url;
                    });
            });
        }

        // 重新执行容器内的 inline script（DOMParser 不会自动执行）
        function reexecuteInlineScripts(container) {
            if (!container) return;
            var scripts = container.querySelectorAll('script:not([src])');
            scripts.forEach(function (old) {
                try {
                    var ns = document.createElement('script');
                    if (old.type) ns.type = old.type;
                    ns.textContent = old.textContent;
                    old.parentNode.replaceChild(ns, old);
                } catch (e) {}
            });
        }

        // 绑定所有 PJAX 链接
        function bindLinks() {
            document.querySelectorAll(PJAX_LINK_SELECTOR).forEach(function (el) {
                if (el.__hdfzPjaxBound) return;
                el.__hdfzPjaxBound = true;
                // 处理 onclick="hdfzGoTo(...)" 的移动端项：拦截 hdfzGoTo
                if (el.getAttribute('onclick') && el.getAttribute('onclick').indexOf('hdfzGoTo') !== -1) {
                    var m = el.getAttribute('onclick').match(/hdfzGoTo\(['"]([^'"]+)['"]\)/);
                    if (m) {
                        var url = m[1];
                        // 保留原始 URL 到 dataset，供 updateSidebarActive 判断（onclick 会被移除）
                        el.dataset.hdfzUrl = url;
                        el.removeAttribute('onclick');
                        el.addEventListener('click', function (e) {
                            e.preventDefault();
                            if (shouldSkip(url)) {
                                window.location.href = url;
                                return;
                            }
                            pjaxNavigate(url, true);
                            // 关闭移动端侧栏
                            if (typeof hdfzToggleSidebar === 'function') hdfzToggleSidebar();
                        });
                    }
                    return;
                }
                // 普通 <a href> 链接
                if (el.tagName === 'A') {
                    el.addEventListener('click', function (e) {
                        var url = el.getAttribute('href');
                        if (shouldSkip(url)) return;  // 让浏览器正常处理
                        e.preventDefault();
                        pjaxNavigate(url, true);
                    });
                }
            });
        }

        // 处理浏览器后退/前进
        window.addEventListener('popstate', function (e) {
            var url = window.location.href;
            if (shouldSkip(url)) {
                window.location.reload();
                return;
            }
            pjaxNavigate(url, false);
        });

        // 初始绑定
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindLinks);
        } else {
            bindLinks();
        }

        // 暴露给移动端 hdfzGoTo 使用
        window.hdfzPjaxNavigate = pjaxNavigate;
        window.hdfzShouldSkip = shouldSkip;
    })();
    </script>
</head>

<body <?php body_class(); ?>>
    <?php if (iro_opt('preload_animation', 'true')) : ?>
        <div id="preload">
            <li data-id="3" class="active">
                <div id="preloader_3"></div>
            </li>
        </div>
    <?php endif; ?>
    <div class="scrollbar" id="bar"></div>

    <!-- HDFZ 独立汉堡菜单（仿 misakaservice.html，零依赖 Sakurairo 主题） -->
    <?php
    $hdfz_sb = '';
    if (is_front_page()) {
        $hdfz_sb = empty($_GET['wall']) ? 'general' : sanitize_text_field($_GET['wall']);
    } elseif (is_page()) {
        $hdfz_sb = get_post_field('post_name', get_queried_object_id());
    }
    ?>
    <div id="hdfz-sb-toggle" onclick="hdfzToggleSidebar()">
        <span>&#9776;</span>
    </div>
    <div id="hdfz-sb-overlay" onclick="hdfzToggleSidebar()"></div>
    <div id="hdfz-sb-sidebar">
        <div class="hdfz-sb-header">
            <span class="hdfz-sb-title">校园墙</span>
            <span class="hdfz-sb-close" onclick="hdfzToggleSidebar()">&times;</span>
        </div>
        <div class="hdfz-sb-menu">
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'general' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(add_query_arg('wall', 'general', home_url('/'))); ?>')">
                <i class="fa-solid fa-bullhorn"></i><span>综合投稿</span>
            </div>
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'literature' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(add_query_arg('wall', 'literature', home_url('/'))); ?>')">
                <i class="fa-solid fa-pen-nib"></i><span>海附文坛</span>
            </div>
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'lost-found' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(add_query_arg('wall', 'lost-found', home_url('/'))); ?>')">
                <i class="fa-solid fa-magnifying-glass-location"></i><span>鹭兰墙 · 失物招领</span>
            </div>
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'club' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(add_query_arg('wall', 'club', home_url('/'))); ?>')">
                <i class="fa-solid fa-people-group"></i><span>社团展示</span>
            </div>
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'alumni-wall' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(home_url('/alumni-wall/')); ?>')">
                <i class="fa-solid fa-graduation-cap"></i><span>立里墙 · 校友墙</span>
            </div>
            <div class="hdfz-sb-divider"></div>
            <div class="hdfz-sb-item <?php echo $hdfz_sb === 'changelog' ? 'sb-active' : ''; ?>" onclick="hdfzGoTo('<?php echo esc_url(home_url('/changelog/')); ?>')">
                <i class="fa-solid fa-clock-rotate-left"></i><span>版本更新</span>
            </div>
            <?php if (is_user_logged_in()) : ?>
                <div class="hdfz-sb-divider"></div>
                <div class="hdfz-sb-item" onclick="hdfzGoTo('<?php echo esc_url(home_url('/wp-admin/')); ?>')">
                    <i class="fa-solid fa-gear"></i><span>后台管理</span>
                </div>
                <div class="hdfz-sb-item" onclick="hdfzGoTo('<?php echo esc_url(wp_logout_url(home_url('/'))); ?>')">
                    <i class="fa-solid fa-right-from-bracket"></i><span>退出登录</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
    function hdfzToggleSidebar() {
        var s = document.getElementById('hdfz-sb-sidebar');
        var o = document.getElementById('hdfz-sb-overlay');
        if (!s || !o) return;
        if (s.style.transform === 'translateX(0px)') {
            s.style.transform = 'translateX(-110%)';
            o.style.opacity = '0';
            o.style.visibility = 'hidden';
        } else {
            s.style.transform = 'translateX(0px)';
            o.style.opacity = '1';
            o.style.visibility = 'visible';
        }
    }
    function hdfzGoTo(url) {
        hdfzToggleSidebar();
        // 优先走 PJAX 无刷新跳转（如有动画），失败/不可用则降级整页跳转
        if (window.hdfzPjaxNavigate && !window.hdfzShouldSkip(url)) {
            window.hdfzPjaxNavigate(url, true);
        } else {
            window.location.href = url;
        }
    }
    </script>
    <!-- 汉堡菜单结束 -->

    <!-- 导航菜单 -->
     <?php if(iro_opt('choice_of_nav_style') == 'sakura'){
        get_template_part('layouts/' . 'sakura_header');
     } else {
        $show_search = (bool)iro_opt('nav_menu_search');
    ?>

    <header class="site-header no-select" role="banner">

        <?php
        // Cache commonly used options
        $show_user_avatar = (bool)iro_opt('nav_user_menu',true);
        $enable_random_graphs = (bool)iro_opt('cover_switch', true) && (bool)iro_opt('cover_random_graphs_switch', true);
        ?>

        <!-- HDFZ 自定义：顶栏左侧站点标识（站点 logo 头像 + 站点名） -->
        <a href="<?php echo esc_url(home_url('/')); ?>" class="hdfz-header-brand">
            <span class="hdfz-header-avatar">
                <img alt="<?php echo esc_attr(get_bloginfo('name')); ?>" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/avatar.png'); ?>" width="40" height="40">
            </span>
            <span class="hdfz-header-site-name"><?php echo esc_html(get_bloginfo('name')); ?></span>
        </a>

        <?php
        // Logo Section - Only process if logo or text is configured
        if (iro_opt('iro_logo') || !empty($nav_text_logo['text'])): ?>
            <div class="site-branding">
                <a href="<?= esc_url(home_url('/')); ?>">
                    <?php if (iro_opt('iro_logo')): ?>
                        <div class="site-title-logo">
                            <img alt="<?= esc_attr(get_bloginfo('name')); ?>"
                                src="<?= esc_url(iro_opt('iro_logo')); ?>"
                                width="auto" height="auto"
                                loading="eager"
                                decoding="async"
                                fetchpriority="high">
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($nav_text_logo['text'])): ?>
                        <div class="site-title"<?php
                        if(!empty($nav_text_logo['font_name'])) {
                            echo ' style="font-family:' . esc_attr($nav_text_logo['font_name']) . '!important;"';
                        } ?>>
                            <?php echo esc_html($nav_text_logo['text']); ?>
                        </div>
                    <?php endif; ?>
                </a>
            </div>
        <?php endif; ?>

        <!-- Search Bar (HDFZ 自定义：顶部居中长搜索条) -->
        <?php if ($show_search): ?>
        <div class="nav-search-wrapper hdfz-search-wrapper">
            <form class="hdfz-search-bar" method="get" action="<?php echo esc_url(home_url()); ?>" role="search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="s" placeholder="<?php esc_attr_e('Search...', 'sakurairo'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" required>
                <button type="submit" class="screen-reader-text"><?php esc_html_e('Search', 'sakurairo'); ?></button>
            </form>
        </div>
        <?php endif; ?>

    </header>

    <!-- HDFZ 自定义：桌面端左侧固定导航栏 -->
    <aside class="hdfz-sidebar-nav" aria-label="<?php esc_attr_e('Primary Navigation', 'hdfz-sakura'); ?>">
        <nav class="hdfz-sidebar-menu">
            <?php
            // 精确计算当前高亮项
            $hdfz_current = '';
            if (is_front_page()) {
                $hdfz_current = empty($_GET['wall']) ? 'general' : sanitize_text_field($_GET['wall']);
            } elseif (is_page()) {
                $hdfz_current = get_post_field('post_name', get_queried_object_id());
            }
            ?>
            <ul class="hdfz-menu-list">
                <li class="<?php echo $hdfz_current === 'general' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(add_query_arg('wall', 'general', home_url('/'))); ?>"><i class="fa-solid fa-bullhorn"></i> 综合投稿</a>
                </li>
                <li class="<?php echo $hdfz_current === 'literature' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(add_query_arg('wall', 'literature', home_url('/'))); ?>"><i class="fa-solid fa-pen-nib"></i> 海附文坛</a>
                </li>
                <li class="<?php echo $hdfz_current === 'lost-found' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(add_query_arg('wall', 'lost-found', home_url('/'))); ?>"><i class="fa-solid fa-magnifying-glass-location"></i> 鹭兰墙 · 失物招领</a>
                </li>
                <li class="<?php echo $hdfz_current === 'club' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(add_query_arg('wall', 'club', home_url('/'))); ?>"><i class="fa-solid fa-people-group"></i> 社团展示</a>
                </li>
                <li class="<?php echo $hdfz_current === 'alumni-wall' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(home_url('/alumni-wall/')); ?>"><i class="fa-solid fa-graduation-cap"></i> 立里墙 · 校友墙</a>
                </li>
                <li class="hdfz-menu-divider"><span></span></li>
                <li class="<?php echo $hdfz_current === 'changelog' ? 'current-menu-item' : ''; ?>">
                    <a href="<?php echo esc_url(home_url('/changelog/')); ?>"><i class="fa-solid fa-clock-rotate-left"></i> 版本更新</a>
                </li>
                <?php if (is_user_logged_in()) : ?>
                    <li class="hdfz-sidebar-divider"></li>
                    <li>
                        <a href="<?php echo esc_url(home_url('/wp-admin/')); ?>"><i class="fa-solid fa-gear"></i> 后台管理</a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><i class="fa-solid fa-right-from-bracket"></i> 退出登录</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </aside>

    <!-- 导航菜单结束 -->
     <?php
     }
     ?>

    <section id="main-container" class="hdfz-with-sidebar">
        <?php
        if (iro_opt('cover_switch')) {
            $filter = iro_opt('random_graphs_filter');
            $cover_height = (iro_opt('cover_full_screen',true)&&is_home()) ? '' : 'headertop-bar';
        ?>
            <div class="headertop <?= esc_attr($filter .' '. $cover_height); ?>">
                <?php get_template_part('layouts/imgbox'); ?>
            </div>
        <?php } ?>
        <div id="page" class="site wrapper">
            <?php
            $use_as_thumb = get_post_meta(get_the_ID(), 'use_as_thumb', true); //'true','only',(default)
            if ($use_as_thumb != 'only') {
                $cover_type = get_post_meta(get_the_ID(), 'cover_type', true);
                if ($cover_type == 'hls') {
                    the_video_headPattern(true);
                } elseif ($cover_type == 'normal') {
                    the_video_headPattern(false);
                } else {
                    the_headPattern();
                }
            } else {
                the_headPattern();
            } ?>
            <div id="content" class="site-content">
