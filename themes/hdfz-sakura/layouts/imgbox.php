<?php
/**
 * 首页封面信息栏（HDFZ 自定义）
 * 还原第一代静态站：全屏 cover.png + 居中大字标题 + 副标题
 */
if (!defined('ABSPATH')) {
    exit;
}
$child_uri = get_stylesheet_directory_uri();
?>

<div id="banner_wave_1"></div>
<div id="banner_wave_2"></div>
<figure id="centerbg" class="centerbg" style="height: 100vh;">
    <div class="focusinfo">
        <h1 class="center-text">海大附中校园墙</h1>
        <div class="header-info">
            <p>学生试运营 · 与学校无关</p>
        </div>
    </div>
</figure>
