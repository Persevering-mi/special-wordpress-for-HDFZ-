/**
 * HDFZ 校友墙 - 前端交互（纯展示）
 * 依赖：jQuery（WordPress 内置）
 */
(function ($) {
    'use strict';

    // 快捷引用
    var CFG = window.hdfzAlumni || {};

    /* ── DOM Ready ────────────────────────────── */
    $(function () {
        // 校友墙页面存在性检查
        var $wall = $('#hdfz-alumni-wall');
        if ($wall.length === 0) return;

        loadAlumniList();
        bindEvents();
    });

    /* ── 事件绑定 ─────────────────────────────── */
    function bindEvents() {
        // 筛选变化
        $('#hdfz-filter-major, #hdfz-filter-year').on('change', function () {
            loadAlumniList();
        });

        // 关键词搜索（输入时即时过滤）
        var searchTimer;
        $('#hdfz-alumni-keyword').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadAlumniList();
            }, 250);
        });
    }

    /* ── 加载校友列表 ─────────────────────────── */
    function loadAlumniList() {
        var $list = $('#hdfz-alumni-list');
        $list.html('<div class="hdfz-alumni-loading"><span class="spinner is-active" style="float:none;"></span> ' + CFG.i18n.loading + '</div>');

        $.ajax({
            url: CFG.ajaxUrl,
            method: 'GET',
            data: {
                action: 'hdfz_alumni_list',
            },
            success: function (res) {
                if (!res || !res.success || !res.data || !res.data.posts) {
                    $list.html('<div class="hdfz-alumni-empty">加载失败，请刷新重试。</div>');
                    return;
                }

                var posts = res.data.posts;

                // 无数据
                if (posts.length === 0) {
                    $list.html('<div class="hdfz-alumni-empty">' + CFG.i18n.noResults + '</div>');
                    return;
                }

                // 客户端筛选
                var major = $('#hdfz-filter-major').val();
                var year  = $('#hdfz-filter-year').val();
                var keyword = $('#hdfz-alumni-keyword').val().trim().toLowerCase();

                var filtered = posts;
                if (major) {
                    filtered = filtered.filter(function (p) {
                        return p.major === major;
                    });
                }
                if (year) {
                    filtered = filtered.filter(function (p) {
                        return String(p.grad_year) === String(year);
                    });
                }
                if (keyword) {
                    filtered = filtered.filter(function (p) {
                        var text = (p.author_name || '') + ' ' + (p.major || '') + ' ' + (p.content ? p.content.rendered : '') + ' ' + (p.tags || '');
                        return text.toLowerCase().indexOf(keyword) !== -1;
                    });
                }

                if (filtered.length === 0) {
                    $list.html('<div class="hdfz-alumni-empty">' + CFG.i18n.noResults + '</div>');
                    return;
                }

                // 更新筛选下拉选项
                updateFilterOptions(posts);

                // 渲染卡片
                var html = '';
                filtered.forEach(function (post) {
                    html += renderCard(post);
                });
                $list.html(html);
            },
            error: function (xhr, status, error) {
                $list.html('<div class="hdfz-alumni-empty">加载失败，请刷新重试。（' + (error || status) + '）</div>');
            }
        });
    }

    /* ── 渲染单条卡片 ─────────────────────────── */
    function renderCard(post) {
        var name    = escapeHtml(post.author_name || '匿名校友');
        var year    = post.grad_year || '';
        var school  = post.school || '';
        var major   = post.major || '';
        var tags    = [];
        // 内容已带 <p>...</p>（来自 the_content 过滤器），先去掉外层 p，再插入新 p 包裹
        var content = (post.content && post.content.rendered || '').replace(/^<p>|<\/p>\s*$/g, '').trim();

        // 解析标签
        if (post.tags) {
            try {
                tags = JSON.parse(post.tags);
            } catch (e) {
                tags = [];
            }
        }

        var html = '<div class="hdfz-alumni-card">';
        html += '<div class="hdfz-alumni-card-header">';
        html += '<h4 class="hdfz-alumni-card-name">' + name + '</h4>';
        if (year) {
            html += '<span class="hdfz-alumni-card-year">' + escapeHtml(String(year)) + ' 届</span>';
        }
        html += '</div>';

        if (school) {
            html += '<div class="hdfz-alumni-card-school">' + escapeHtml(school) + '</div>';
        }

        if (major) {
            html += '<div class="hdfz-alumni-card-major">' + escapeHtml(major) + '</div>';
        }

        if (tags.length > 0) {
            html += '<div class="hdfz-alumni-card-tags">';
            tags.forEach(function (tag) {
                html += '<span class="hdfz-alumni-card-tag">' + escapeHtml(tag) + '</span>';
            });
            html += '</div>';
        }

        html += '<div class="hdfz-alumni-card-content">' + content + '</div>';
        html += '</div>';
        return html;
    }

    /* ── 更新筛选下拉选项 ─────────────────────── */
    function updateFilterOptions(posts) {
        var majors = {};
        var years  = {};

        posts.forEach(function (post) {
            if (post.major) majors[post.major] = true;
            if (post.grad_year) years[post.grad_year] = true;
        });

        // 专业下拉
        var $majorSelect = $('#hdfz-filter-major');
        var currentMajor = $majorSelect.val();
        $majorSelect.find('option:not(:first)').remove();
        Object.keys(majors).sort().forEach(function (m) {
            $majorSelect.append('<option value="' + escapeHtml(m) + '"' + (m === currentMajor ? ' selected' : '') + '>' + escapeHtml(m) + '</option>');
        });

        // 年份下拉
        var $yearSelect = $('#hdfz-filter-year');
        var currentYear = $yearSelect.val();
        $yearSelect.find('option:not(:first)').remove();
        Object.keys(years).sort().forEach(function (y) {
            $yearSelect.append('<option value="' + escapeHtml(y) + '"' + (y === currentYear ? ' selected' : '') + '>' + escapeHtml(y) + ' 届</option>');
        });
    }

    /* ── 工具函数 ────────────────────────────── */
    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

})(jQuery);
