/**
 * HDFZ Markdown 双栏编辑器
 * 左边 Markdown 输入,右边实时预览
 */
(function ($) {
    'use strict';

    function escapeHtml(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    // 简单 Markdown → HTML 转换器（独立内联，避免依赖外部库）
    function md(text) {
        if (!text) return '';
        var lines = text.split('\n');
        var html = '';
        var inList = false;
        var listType = null;
        var i;

        function closeList() {
            if (inList) {
                html += '</' + listType + '>';
                inList = false;
                listType = null;
            }
        }

        function inline(s) {
            return s
                .replace(/!\[([^\]]*)\]\(([^)]+)\)/g, function(m, alt, url) {
                    return '<img src="' + url + '" alt="' + alt + '" style="max-width:100%;">';
                })
                .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank">$1</a>')
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/\*([^*]+)\*/g, '<em>$1</em>')
                .replace(/~~([^~]+)~~/g, '<del>$1</del>');
        }

        for (i = 0; i < lines.length; i++) {
            var line = lines[i];
            var t = line.trim();

            var h = t.match(/^(#{1,6})\s+(.+)$/);
            if (h) {
                closeList();
                html += '<h' + h[1].length + '>' + inline(h[2]) + '</h' + h[1].length + '>';
                continue;
            }
            if (/^[-*_]{3,}$/.test(t)) {
                closeList();
                html += '<hr>';
                continue;
            }
            var ul = t.match(/^[-*+]\s+(.+)$/);
            if (ul) {
                if (!inList || listType !== 'ul') {
                    closeList();
                    html += '<ul>';
                    inList = true; listType = 'ul';
                }
                html += '<li>' + inline(ul[1]) + '</li>';
                continue;
            }
            var ol = t.match(/^\d+\.\s+(.+)$/);
            if (ol) {
                if (!inList || listType !== 'ol') {
                    closeList();
                    html += '<ol>';
                    inList = true; listType = 'ol';
                }
                html += '<li>' + inline(ol[1]) + '</li>';
                continue;
            }
            var bq = t.match(/^>\s?(.*)$/);
            if (bq) {
                closeList();
                html += '<blockquote>' + inline(bq[1]) + '</blockquote>';
                continue;
            }
            if (t === '') {
                closeList();
                if (html && !html.endsWith('\n')) html += '\n';
                continue;
            }
            closeList();
            html += '<p>' + inline(t) + '</p>\n';
        }
        closeList();
        return html;
    }

    function render() {
        var $box = $('#hdfz-md-box');
        if (!$box.length) return;
        var src = $('#hdfz-md-source').val();
        $('#hdfz-md-preview').html(md(src));
    }

    function syncToEditor() {
        var src = $('#hdfz-md-source').val();
        var html = md(src);
        if (typeof tinyMCE !== 'undefined' && tinyMCE.get('content')) {
            tinyMCE.get('content').setContent(html);
            $('#content').val(html);
            alert('已同步到主编辑器');
        } else if ($('#content').length) {
            $('#content').val(html);
            alert('已同步到主编辑器（请保存）');
        } else {
            alert('未找到主编辑器');
        }
    }

    $(function () {
        if (!$('#hdfz-md-box').length) return;
        $('#hdfz-md-source').on('input', render);
        $('#hdfz-md-apply').on('click', function (e) {
            e.preventDefault();
            syncToEditor();
        });
        // 初始化时从主编辑器读取内容
        if (typeof tinyMCE !== 'undefined' && tinyMCE.get('content')) {
            var initial = tinyMCE.get('content').getContent();
            // 反向解析（把已有 HTML 转回 Markdown 比较复杂，这里仅取纯文本）
            $('#hdfz-md-source').val($('#content').val() || '');
        } else {
            $('#hdfz-md-source').val($('#content').val() || '');
        }
        render();
    });
})(jQuery);
