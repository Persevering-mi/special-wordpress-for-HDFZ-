<?php
/**
 * Plugin Name: HDFZ 校友墙
 * Plugin URI:  https://github.com/fulenimenle/HDFZwebsite4
 * Description: 海大附中校园墙——校友墙模块（纯展示）。注册 hdfz_alumni CPT，提供浏览/筛选接口，公开访问无需登录。
 * Version:     1.0.3
 * Author: 方博毅
 * Author URI:  https://hdfzer.cn
 * License:     GPL-2.0-or-later
 * Text Domain: hdfz-alumni
 * Domain Path: /languages
 *
 * @package Hdfz_Alumni
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'HDFZ_ALUMNI_VERSION', '1.0.3' );
define( 'HDFZ_ALUMNI_PATH', plugin_dir_path( __FILE__ ) );
define( 'HDFZ_ALUMNI_URL', plugin_dir_url( __FILE__ ) );

/* ── 加载子模块 ─────────────────────────────────── */
require_once HDFZ_ALUMNI_PATH . 'includes/class-alumni-cpt.php';
require_once HDFZ_ALUMNI_PATH . 'includes/class-alumni-api.php';
require_once HDFZ_ALUMNI_PATH . 'includes/class-alumni-form.php';

/* ── 初始化钩子 ─────────────────────────────────── */
add_action( 'plugins_loaded', 'hdfz_alumni_init' );

/**
 * 插件初始化：实例化各子模块并注册钩子。
 */
function hdfz_alumni_init() {
    // CPT 注册
    $cpt = new Hdfz_Alumni_CPT();
    $cpt->register();

    // API 端点
    $api = new Hdfz_Alumni_API();
    $api->register();

    // 前端表单与短代码
    $form = new Hdfz_Alumni_Form();
    $form->register();
}

/* ── 激活钩子：自动创建政策页面 ─────────────────── */
register_activation_hook( __FILE__, 'hdfz_alumni_activate' );

/**
 * 插件激活时执行：
 * 1. 刷新永久链接（CPT 生效）
 * 2. 自动创建用户政策 & 隐私政策页面
 */
function hdfz_alumni_activate() {
    // 刷新 rewrite 规则，使 CPT 路由生效
    flush_rewrite_rules();

    // 激活时的管理员作为页面作者，避免 post_author 为 0
    $author_id = get_current_user_id() ?: 1;

    // 创建用户政策页面
    if ( ! get_page_by_path( 'user-policy' ) ) {
        wp_insert_post( array(
            'post_title'   => '用户政策',
            'post_name'    => 'user-policy',
            'post_content' => hdfz_alumni_default_user_policy(),
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_author'  => $author_id,
            'comment_status' => 'closed',
        ) );
    }

    // 创建隐私政策页面
    if ( ! get_page_by_path( 'privacy-policy' ) ) {
        wp_insert_post( array(
            'post_title'   => '隐私政策',
            'post_name'    => 'privacy-policy',
            'post_content' => hdfz_alumni_default_privacy_policy(),
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_author'  => $author_id,
            'comment_status' => 'closed',
        ) );
    }
}

/* ── 停用钩子 ──────────────────────────────────── */
register_deactivation_hook( __FILE__, 'hdfz_alumni_deactivate' );

/**
 * 插件停用时刷新永久链接。
 */
function hdfz_alumni_deactivate() {
    flush_rewrite_rules();
}

/* ── 违禁词过滤占位函数 ──────────────────────────── */

/**
 * 违禁词检测占位函数。
 * 当 hdfz-wordfilter 插件就绪后，此函数会被其覆盖；
 * 在此之前始终返回空数组（即不拦截）。
 *
 * @param string $text 待检测文本。
 * @return array 命中词列表，空数组表示通过。
 */
if ( ! function_exists( 'hdfz_filter_words' ) ) {
    function hdfz_filter_words( $text ) {
        // 占位：hdfz-wordfilter 插件就绪后会提供真正的实现
        return array();
    }
}

/* ── 政策文档默认内容 ──────────────────────────── */

/**
 * 返回用户政策默认内容。
 */
function hdfz_alumni_default_user_policy() {
    return <<<HTML
<h2>一、总则</h2>
<p>海大附中校园墙（以下简称"本站"）是由学生自发组建、独立运营的校内信息交流平台，不属于学校官方，不受学校团委或学生会的直接管理。本政策适用于所有注册及使用本站服务的用户。</p>

<h2>二、谁可以使用</h2>
<p>本站仅限海大附中在校学生使用。注册需经过真人审核，审核通过后方可正常使用本站功能。</p>

<h2>三、注册与审核规则</h2>
<ol>
<li>注册时需提供<strong>真实姓名</strong>和<strong>手机号</strong>，并通过手机短信验证码完成身份核验。</li>
<li>邮箱为选填项。</li>
<li>提交注册后，账号状态为"待审核"，管理员将核对姓名后人工审核通过。</li>
<li>审核通过后，用户方可登录并使用本站功能。</li>
</ol>

<h2>四、登录方式</h2>
<p>本站采用<strong>手机验证码登录</strong>，无需记忆密码。具体规则：</p>
<ul>
<li>输入手机号，点击"获取验证码"，输入收到的 6 位短信验证码即可登录。</li>
<li>验证码有效期为 5 分钟。</li>
<li>同一手机号 1 分钟内只能发送 1 次验证码。</li>
</ul>

<h2>五、小额验证费说明</h2>
<p>为防止恶意注册和机器人滥用，注册时可能需要支付极小金额的验证费（如 ¥0.01）。该费用<strong>不以盈利为目的</strong>，仅用于抬高机器人注册门槛。验证费的具体金额和收取方式以注册页面提示为准。</p>

<h2>六、投稿规则</h2>
<ol>
<li>第一阶段的稿件发布采用<strong>外联投稿</strong>模式：同学通过 QQ/微信等渠道投稿给运营同学，运营同学筛选编辑后由管理员在 WordPress 后台手动发布。</li>
<li>新闻类稿件需经过额外审核。</li>
<li>所有稿件发布前均经过运营人工审核。</li>
</ol>

<h2>七、匿名规则</h2>
<ul>
<li>登录用户在部分功能中可选择匿名发布。</li>
<li>匿名发布的内容在前端不显示真实身份，但匿名记录在册。具体说明请参见《隐私政策》。</li>
<li>发帖界面不会明示"匿名记录在册"的提示。</li>
</ul>

<h2>八、举报机制</h2>
<p>用户如发现不当内容，可通过站内举报功能进行举报。运营团队将在收到举报后尽快处理。</p>

<h2>九、违规处理</h2>
<p>违反本政策或发布不当内容的用户，运营团队有权采取以下措施：</p>
<ul>
<li>删除违规内容</li>
<li>警告</li>
<li>临时封禁账号</li>
<li>永久封禁账号</li>
</ul>

<h2>十、发稿渠道说明</h2>
<p>本站稿件以<strong>网站直接发布</strong>为主。微信公众号作为可选分发渠道，审核通过的内容也可经公众号再发布一次，以覆盖更多读者。</p>

<h2>十一、政策更新</h2>
<p>本站保留随时修改本政策的权利。政策更新后将在本页面发布，不再另行通知。继续使用本站即视为同意修改后的政策。</p>

<h2>十二、联系方式</h2>
<p>如对本政策有任何疑问，请通过站内公布的联系方式与运营团队联系。</p>
HTML;
}

/**
 * 返回隐私政策默认内容。
 */
function hdfz_alumni_default_privacy_policy() {
    return <<<HTML
<h2>一、总则</h2>
<p>海大附中校园墙（以下简称"本站"）重视用户隐私保护。本政策说明本站如何收集、使用、存储和保护您的个人信息。使用本站即表示您同意本政策所述内容。</p>

<h2>二、我们收集哪些信息</h2>
<p>在您注册和使用本站服务时，我们可能收集以下信息：</p>
<ul>
<li><strong>姓名</strong>（注册时必填，用于真人审核）</li>
<li><strong>手机号</strong>（注册时必填，用于短信验证码登录）</li>
<li><strong>邮箱</strong>（选填）</li>
<li><strong>头像</strong>（登录后可上传）</li>
<li><strong>生日</strong>（登录后可填写）</li>
<li><strong>个人简介</strong>（登录后可填写）</li>
<li><strong>投稿/发布内容</strong>（包括校友寄语、评论等）</li>
</ul>

<h2>三、信息存储与加密</h2>
<p>我们采用以下措施保护您的个人信息：</p>
<ul>
<li><strong>姓名、手机号、邮箱</strong>采用 AES 加密存储于 WordPress 用户元数据（usermeta）中，数据库中不存储明文。</li>
<li>所有数据存储于本站服务器，数据库为 MySQL。</li>
<li>网站全站启用 HTTPS 加密传输。</li>
</ul>

<h2>四、短信验证码服务商</h2>
<p>本站接入短信服务商（如阿里云短信或腾讯云短信）仅用于<strong>发送短信验证码</strong>，不会将您的手机号用于其他用途或提供给短信服务商以外的第三方。</p>

<h2>五、匿名发布的说明</h2>
<p>本站支持用户在部分功能中选择匿名发布。匿名发布后：</p>
<ul>
<li>前端其他用户看不到发布者的真实身份。</li>
<li>系统后台仍记录发布者的真实身份，以备必要时的追溯和责任认定。</li>
<li>匿名记录仅在法律要求或严重违规情况下才会被查阅。</li>
</ul>

<h2>六、联系方式字段的保护与风险</h2>
<p>如果用户在投稿中主动填写联系方式（手机号、QQ、微信等），该信息将<strong>加密存储</strong>。但用户需知悉：联系方式一旦对外展示，存在被第三方获取的风险。本站建议用户谨慎选择是否公开展示联系方式。</p>

<h2>七、数据导出与删除权</h2>
<p>用户有权申请导出或删除其个人数据：</p>
<ul>
<li><strong>数据导出</strong>：用户可通过联系运营团队申请导出其个人数据。</li>
<li><strong>数据删除</strong>：用户可申请删除其账号及关联数据。删除后，账号将无法恢复，相关内容（如匿名发布的帖子）可能保留但脱离账号关联。</li>
</ul>

<h2>八、数据不出校</h2>
<p>本站所有用户数据存储于学校可控的服务器环境中，<strong>不进行跨境传输</strong>，不存储于境外服务器或云平台。</p>

<h2>九、不与第三方共享</h2>
<p>除以下情况外，本站<strong>不向任何第三方共享用户个人信息</strong>：</p>
<ul>
<li>法律法规要求</li>
<li>司法机关或行政机关依法要求</li>
<li>为保护本站及其他用户的合法权益所必需</li>
</ul>

<h2>十、Cookie 使用</h2>
<p>本站使用 Cookie 维持用户登录状态。关闭浏览器后 Cookie 自动失效，不会长期追踪用户行为。</p>

<h2>十一、政策更新</h2>
<p>本站保留随时修改本政策的权利。政策更新后将在本页面发布，不再另行通知。继续使用本站即视为同意修改后的政策。</p>

<h2>十二、联系方式</h2>
<p>如对本隐私政策有任何疑问，请通过站内公布的联系方式与运营团队联系。</p>
HTML;
}
