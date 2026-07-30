<?php
/**
 * HDFZ Sakura 子主题 functions.php
 * 继承 Sakurairo，承载：第一代静态站内容迁移 + 主导航 + 后续功能钩子入口。
 * 注意：本文件只增不改 Sakurairo 原有行为。
 */

// ============================================================
// 0. 接管 Sakurairo 动态背景：彻底关闭"随机背景/骰子"，锁定本地背景
//    —— 解决"背景闪一下就消失"：Sakurairo 默认用 skin_bg0(空) 覆盖 body 背景，
//       远程图床(api.fuukei.org / s.nmxc.ltd)离线即空白。这里把所有皮肤背景、
//       随机封面 API 都指向本地图片，并关闭骰子开关，让子主题 CSS 全权控制背景。
// ============================================================
add_filter('option_iro_options', function ($opts) {
    if (!is_array($opts)) {
        return $opts;
    }
    $assets = get_stylesheet_directory_uri() . '/assets/images';
    $bg     = $assets . '/bg1.png';
    $cover  = $assets . '/cover.png';

    // 关闭随机背景骰子按钮 + 封面/前端背景集成
    $opts['cover_random_graphs_switch'] = false;
    $opts['site_bg_as_cover']           = false;

    // 皮肤背景(reception_background.img1~img5)全部指向本地 bg1.png，
    // JS 不会再清空 body 背景（skin_bg0 原为空 = 远程图床）
    $opts['reception_background'] = array(
        'img1' => $bg,
        'img2' => $bg,
        'img3' => $bg,
        'img4' => $bg,
        'img5' => $bg,
    );

    // 随机封面 API 指向本地 cover.png，避免远程图床失败导致空白
    $opts['random_graphs_options']     = 'external_api';
    $opts['random_graphs_link']        = $cover;
    $opts['random_graphs_link_mobile'] = $cover;

    return $opts;
});

// ============================================================
// 1. 注册校园墙主导航菜单位置
// ============================================================
add_action('after_setup_theme', function () {
    register_nav_menus(array(
        'primary'      => __('校园墙主导航', 'hdfz-sakura'),
        'hdfz_primary' => __('校园墙主导航（兼容）', 'hdfz-sakura'),
    ));
});

// ============================================================
// 2. 加载子主题样式（覆盖/补充 Sakurairo 默认视觉）
// ============================================================
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'hdfz-sakura-style',
        get_stylesheet_directory_uri() . '/style.css',
        array(),
        '2.0.0'
    );
}, 20);

// 确保已存在的“校园墙导航”菜单被挂到 Sakurairo 的 primary 位置
add_action('after_setup_theme', 'hdfz_ensure_menu_locations', 20);
function hdfz_ensure_menu_locations() {
    $menu = wp_get_nav_menu_object('校园墙导航');
    if (!$menu) {
        return;
    }
    $locations = get_theme_mod('nav_menu_locations', array());
    $changed = false;
    if (empty($locations['primary']) || $locations['primary'] !== $menu->term_id) {
        $locations['primary'] = $menu->term_id;
        $changed = true;
    }
    if (empty($locations['hdfz_primary']) || $locations['hdfz_primary'] !== $menu->term_id) {
        $locations['hdfz_primary'] = $menu->term_id;
        $changed = true;
    }
    if ($changed) {
        set_theme_mod('nav_menu_locations', $locations);
    }
}

// 确保主导航包含投票、版本更新等后续新增的页面
add_action('after_setup_theme', 'hdfz_ensure_menu_items', 25);
function hdfz_ensure_menu_items() {
    $menu = wp_get_nav_menu_object('校园墙导航');
    if (!$menu) {
        return;
    }
    $menu_id = $menu->term_id;
    $existing = wp_get_nav_menu_items($menu_id);
    $existing_urls = array();
    foreach ((array) $existing as $item) {
        $existing_urls[] = untrailingslashit($item->url);
    }

    $wanted = array(
        'votes'     => array('title' => '投票', 'slug' => 'votes'),
        'changelog' => array('title' => '版本更新', 'slug' => 'changelog'),
    );
    $order = count($existing) + 1;
    foreach ($wanted as $key => $mi) {
        $pg = get_page_by_path($mi['slug']);
        if (!$pg) {
            continue;
        }
        $url = untrailingslashit(get_permalink($pg->ID));
        if (in_array($url, $existing_urls, true)) {
            continue;
        }
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-object-id' => $pg->ID,
            'menu-item-object'    => 'page',
            'menu-item-type'      => 'post_type',
            'menu-item-title'     => $mi['title'],
            'menu-item-status'    => 'publish',
            'menu-item-position'  => $order++,
        ));
    }
}

// ============================================================
// 2. 一次性迁移第一代 static-site 的 6 个页面内容
//    （约束：只能多不能少——原文案全部保留，新站在此基础上加功能）
//    用 option 锁 hdfz_static_imported 防重复导入。
// ============================================================
add_action('after_setup_theme', 'hdfz_import_static_content');
function hdfz_import_static_content() {
    if (get_option('hdfz_static_imported')) {
        return;
    }

    $pages = array(
        'campus-wall' => array(
            'post_title'   => '海大附中校园墙',
            'post_content' => <<<HTML
<p class="hdfz-lead">海大附中校园墙 · 学生试运营，与学校无关</p>
<p>广告位持续招新中</p>
<h2>公告栏</h2>
<p>持续招新中（新老都欢迎）</p>
<h2>频道一览</h2>
<div class="hdfz-channels">
  <h3>我的世界</h3>
  <p>无门槛！！！无论是大佬又或是小白我们都竭力欢迎~ <a href="/mc/">点击了解详情</a></p>
  <h3>Ctrl喵 · 发烧友（编程建模）</h3>
  <p>无门槛哦喵~ 热烈欢迎每一个对程序、建模、ai感兴趣的同学喵~ <a href="/pc/">点击了解详情</a></p>
  <h3>宣传投稿</h3>
  <p>想投稿：寻找志同道合的搭子？想打广告？项目化找不到人？你敢说，我敢放！（po文除外） <a href="/misc/">点击了解详情</a></p>
</div>
<p>没找到想要的？<a href="mailto:notofficalhdfzsubmit@outlook.com">点这里投稿</a>！</p>
HTML
        ),
        'mc' => array(
            'post_title'   => '我的世界java版服务器真诚招新!',
            'post_content' => <<<HTML
<div class="hdfz-page-banner"><img src="/wp-content/themes/hdfz-sakura/assets/images/mc-banner.png" alt="mc banner"></div>
<p>无论你是 MC 大佬还是第一次点开游戏的萌新，我们都欢迎你来玩～</p>
<h2>🌟 我们有什么？</h2>
<ul>
  <li>🖥️ 自带服务器：24h 在线，10 人同屏无压力，进群就有 IP</li>
  <li>👥 自带大佬：有生电、建筑大佬</li>
  <li>🏗️ 无限制：建筑、生电、种田、音乐、闲逛 只要你喜欢就一定能找到你想要的</li>
  <li>🎮 联机不孤单：人常驻群里，每天都有新截图、新吐槽、新想法</li>
  <li>嘘🤫 隐藏福利（小声）：有女仆咖啡厅（还有女仆渚薰🥰）</li>
</ul>
<h2>🚪 进来需要什么？</h2>
<p>只需要一样：对"创造"有兴趣。不会玩？学长带新。不敢进？都是很好相处的~ 没时间？潜水也行，看别人玩也算参与~</p>
<h2>📞 怎么加入？</h2>
<p>发送邮件到：notofficalhdfzmc@outlook.com 记得写上微信号~可以简单的介绍一下自己哦~</p>
<p>期待与你一起在方块世界里，造出属于海大附中的那座城。🏰✨</p>
<p>自强不息 · 同舟共济</p>
HTML
        ),
        'pc' => array(
            'post_title'   => '编程建模 & 服务器',
            'post_content' => <<<HTML
<div class="hdfz-page-banner"><img src="/wp-content/themes/hdfz-sakura/assets/images/pc-banner.png" alt="pc banner"></div>
<p>Ctrl+S 保存灵感喵~ Ctrl+Z 撤销社恐喵~ Ctrl+Y 重来一次喵~ Ctrl+C ……这个不是抄，是"借鉴"！Ctrl+V 贴到自己项目里，Ctrl+A 全选——喵呀写错了整个删掉重写。 Ctrl 喵~，属于每一个技术感兴趣的同学哦喵~</p>
<h2>✨ 这里有什么？</h2>
<ul>
  <li>编程入门：Python、网页、服务器 — 从零带你写出第一个 Hello World</li>
  <li>3D 建模：Inventor 上手、模型导出、产品原型 — 把脑洞变成实体物</li>
  <li>服务器运维：搭网站、搞 MC 服务器、玩 Linux — 懂 terminal 就懂世界</li>
  <li>数学建模：部分赛题、论文写作、Matlab/Python 实现 — 参赛比赛一起干</li>
  <li>AI 探索：玩转小龙虾（CodeBuddy）、使用智能体、让 AI 帮你完成项目 — 不需要自己训练模型</li>
</ul>
<h2>🎮 活动形式</h2>
<ul>
  <li>群内互帮互助：有问题群里甩一句，总有热心人秒回——线上也能热热闹闹</li>
  <li>远程协作：连麦写代码、帮忙 debug、一起肝项目</li>
  <li>零基础友好：学长带飞，手把手带你入门，不怕你不会，就怕你不来</li>
</ul>
<h2>🚪 进来需要什么？</h2>
<p>只要你有兴趣。不会？教你。没电脑？先看别人敲，进来再说。</p>
<h2>📞 怎么加入？</h2>
<p>发送邮件至 notofficalhdfzpc@outlook.com 附上微信号 — 方便对接 ~ 也可以简单介绍一下自己 ~</p>
<p>自强不息 · 同舟共济</p>
HTML
        ),
        'misc' => array(
            'post_title'   => '宣传投稿 · 校园墙',
            'post_content' => <<<HTML
<div class="hdfz-page-banner"><img src="/wp-content/themes/hdfz-sakura/assets/images/misc-banner.png" alt="misc banner"></div>
<p>有一个想让人知道的项目、活动、创意；有一个想与志同道合的伙伴搭子的心；或者只是想冲着校园喊一声"我在这里"。海大附中校园墙，就是你的扩音器。📣</p>
<h2>📢 你可以投什么？</h2>
<ul>
  <li>活动推广：各种搭子，比如ACG二次元、竞赛、演出、阅读、游戏等等</li>
  <li>项目展示：你的作品创意，比如想要全校品鉴一下自己的大作?</li>
  <li>二手 / 求助：出闲置、求助信息</li>
  <li>随便说说：想发点有意思的东西？投稿格式不限，只要是正经内容~</li>
</ul>
<h2>📋 投稿规则</h2>
<ul>
  <li>内容健康、积极</li>
  <li>点名🈲：po文</li>
  <li>学校老师或者同学的同人</li>
  <li>提供word文档</li>
  <li>审核通过后在首页公告栏展示</li>
</ul>
<h2>📞 怎么投？</h2>
<p>邮件：notofficalhdfzsubmit@outlook.com 附上微信号和你想发的word文档</p>
<p>你的声音，值得被听见。📣</p>
<p>自强不息 · 同舟共济</p>
HTML
        ),
    );

    $ids = array();
    foreach ($pages as $slug => $p) {
        $existing = get_page_by_path($slug);
        if ($existing) {
            $ids[$slug] = $existing->ID;
            continue;
        }
        $ids[$slug] = wp_insert_post(array(
            'post_title'   => $p['post_title'],
            'post_name'    => $slug,
            'post_content' => $p['post_content'],
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ));
    }

    // 设置静态首页 = campus-wall
    if (!empty($ids['campus-wall'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['campus-wall']);
    }

    // 创建导航菜单
    $menu_name = '校园墙导航';
    $menu = wp_get_nav_menu_object($menu_name);
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu($menu_name);

    $order = 0;
    $menu_items = array(
        array('type' => 'custom', 'title' => '校园墙', 'url' => home_url('/')),
        array('type' => 'page',   'slug'  => 'mc'),
        array('type' => 'page',   'slug'  => 'pc'),
        array('type' => 'page',   'slug'  => 'misc'),
    );
    foreach ($menu_items as $mi) {
        $order++;
        if ($mi['type'] === 'custom') {
            wp_update_nav_menu_item($menu_id, 0, array(
                'menu-item-title'     => $mi['title'],
                'menu-item-url'       => $mi['url'],
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $order,
            ));
        } else {
            $pg = get_page_by_path($mi['slug']);
            if ($pg) {
                wp_update_nav_menu_item($menu_id, 0, array(
                    'menu-item-object-id' => $pg->ID,
                    'menu-item-object'    => 'page',
                    'menu-item-type'      => 'post_type',
                    'menu-item-title'     => $mi['title'],
                    'menu-item-status'    => 'publish',
                    'menu-item-position'  => $order,
                ));
            }
        }
    }
    $locations = get_theme_mod('nav_menu_locations', array());
    $locations['primary'] = $menu_id;
    $locations['hdfz_primary'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);

    update_option('hdfz_static_imported', 1);
}

// ============================================================
// 3. 后台菜单精简：只保留校园墙运营需要的菜单
// ============================================================
add_action('admin_menu', 'hdfz_simplify_admin_menu', 999);
function hdfz_simplify_admin_menu() {
    // 这些菜单对运营同学不是必须的，先隐藏
    remove_menu_page('themes.php');          // 外观
    remove_menu_page('tools.php');           // 工具
    remove_menu_page('options-general.php'); // 设置
    remove_menu_page('edit-comments.php');   // 评论（如需可在稿件内查看）

    // 移除文章菜单（只用 hdfz_post）
    remove_menu_page('edit.php');

    // 调整菜单顺序：把校园墙相关菜单置顶
    global $menu;
    if (empty($menu)) {
        return;
    }
    $wanted = array(
        'upload.php',                     // 媒体
        'users.php',                      // 用户
        'plugins.php',                    // 插件
        'edit.php?post_type=hdfz_post',   // 校园墙稿件
        'edit.php?post_type=hdfz_alumni', // 校友墙
        'edit.php?post_type=page',        // 页面
    );
    $ordered = array();
    $others  = array();
    foreach ($menu as $idx => $item) {
        $slug = $item[2] ?? '';
        if (in_array($slug, $wanted, true)) {
            $ordered[] = $item;
        } else {
            $others[] = $item;
        }
    }
    // 按 wanted 顺序重排
    usort($ordered, function ($a, $b) use ($wanted) {
        return array_search($a[2], $wanted, true) <=> array_search($b[2], $wanted, true);
    });
    $menu = array_merge($ordered, $others);
}

// 保底钩子：无论如何确保"插件"菜单存在（优先级 10000）
add_action('admin_menu', function () {
    global $menu;
    foreach ((array)$menu as $m) {
        if (is_array($m) && !empty($m[2]) && $m[2] === 'plugins.php') return;
    }
    $item = array(
        '插件',
        'activate_plugins',
        'plugins.php',
        '',
        'menu-top menu-icon-plugins',
        'menu-plugins',
        'dashicons-admin-plugins',
    );
    $new = array();
    $done = false;
    foreach ((array)$menu as $k => $m) {
        if (!$done && is_array($m) && !empty($m[2]) && $m[2] === 'users.php') {
            $new[] = $item; $done = true;
        }
        $new[] = $m;
    }
    if (!$done) $new[] = $item;
    $menu = $new;
}, 10000);

// 登录后管理员跳后台，普通用户跳首页
add_filter('login_redirect', 'hdfz_login_redirect', 10, 3);
function hdfz_login_redirect($redirect_to, $request, $user) {
    if ($user && is_a($user, 'WP_User') && user_can($user, 'manage_options')) {
        return admin_url();
    }
    return $redirect_to;
}

// 全局关闭评论功能（第一阶段不包含评论）
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_filter('show_admin_bar', '__return_false');

// ============================================================
// 4. 禁用作者归档页，去除所有作者头像/名字的可点击跳转
// ============================================================
add_action('template_redirect', 'hdfz_disable_author_archive');
function hdfz_disable_author_archive() {
    if (is_author()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
        // 让 WordPress 渲染 404 模板
        add_action('wp', function () {
            if (is_404()) {
                // 已由 WordPress 自动选择 404.php
            }
        });
    }
}

// 让作者链接指向空操作，所有作者名字/头像点击不跳转
add_filter('author_link', 'hdfz_disable_author_link', 10, 3);
function hdfz_disable_author_link($link, $author_id, $author_nicename) {
    return 'javascript:void(0);';
}

// 在最终输出中给作者链接加 pointer-events:none，确保完全不跳转
add_action('wp_head', 'hdfz_author_link_css');
function hdfz_author_link_css() {
    echo '<style>.author.vcard a, .byline a, a[href="javascript:void(0);"].url.fn.n, .meta-author a, a[href*="/author/"] { pointer-events:none !important; cursor:default !important; text-decoration:none !important; color:inherit !important; }</style>';
    echo '<style>.author.vcard, .byline, .meta-author, .post-footer .meta { display:none !important; }</style>';
    echo '<script>document.addEventListener("DOMContentLoaded",function(){document.body.classList.remove("dark");var d=document.getElementById("dark-bg");if(d)d.remove();});</script>';
    echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".meta-author a, .author.vcard a, .byline a, .entry-census a[rel=author], a[href*=\"/author/\"]");if(a){e.preventDefault();e.stopPropagation();}},true);</script>';
}

// 所有页面/文章默认关闭评论（新建时）
add_action('init', function () {
    if (get_option('default_comment_status') !== 'closed') {
        update_option('default_comment_status', 'closed');
    }
    if (get_option('default_ping_status') !== 'closed') {
        update_option('default_ping_status', 'closed');
    }
    if (get_option('comment_registration') != '0') {
        update_option('comment_registration', 0);
    }
});
