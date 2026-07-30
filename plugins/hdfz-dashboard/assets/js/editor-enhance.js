/**
 * HDFZ 编辑器增强
 * 1. Markdown 粘贴转换（粘贴时自动将 Markdown 转为对应版式）
 * 2. 快速图片上传按钮（光标处插入）
 */
(function () {
    'use strict';

    // ── Markdown 粘贴转换 ──────────────────────
    // 简单的 Markdown → HTML 转换器
    function mdToHtml(text) {
        var lines = text.split('\n');
        var html = '';
        var inList = false;
        var listType = null;

        for (var i = 0; i < lines.length; i++) {
            var line = lines[i];
            var trimmed = line.trim();

            // 标题
            var headingMatch = trimmed.match(/^(#{1,6})\s+(.+)$/);
            if (headingMatch) {
                closeList();
                var level = headingMatch[1].length;
                html += '<h' + level + '>' + inlineMd(headingMatch[2]) + '</h' + level + '>';
                continue;
            }

            // 水平线
            if (/^[-*_]{3,}$/.test(trimmed)) {
                closeList();
                html += '<hr>';
                continue;
            }

            // 无序列表
            var ulMatch = trimmed.match(/^[-*+]\s+(.+)$/);
            if (ulMatch) {
                if (!inList || listType !== 'ul') {
                    closeList();
                    html += '<ul>';
                    inList = true;
                    listType = 'ul';
                }
                html += '<li>' + inlineMd(ulMatch[1]) + '</li>';
                continue;
            }

            // 有序列表
            var olMatch = trimmed.match(/^\d+\.\s+(.+)$/);
            if (olMatch) {
                if (!inList || listType !== 'ol') {
                    closeList();
                    html += '<ol>';
                    inList = true;
                    listType = 'ol';
                }
                html += '<li>' + inlineMd(olMatch[1]) + '</li>';
                continue;
            }

            // 引用
            var blockquoteMatch = trimmed.match(/^>\s?(.*)$/);
            if (blockquoteMatch) {
                closeList();
                html += '<blockquote>' + inlineMd(blockquoteMatch[1]) + '</blockquote>';
                continue;
            }

            // 空行 = 段落分隔
            if (trimmed === '') {
                closeList();
                if (html.length > 0 && !html.endsWith('\n\n')) {
                    html += '\n\n';
                }
                continue;
            }

            // 普通段落
            closeList();
            html += '<p>' + inlineMd(trimmed) + '</p>';
        }

        closeList();
        return html;

        function closeList() {
            if (inList) {
                html += '</' + listType + '>';
                inList = false;
                listType = null;
            }
        }
    }

    // 行内 Markdown 转换（**粗体** *斜体* `代码` [链接](url) ![图片](url)）
    function inlineMd(text) {
        if (!text) return '';
        return text
            // 图片 ![alt](url)
            .replace(/!\[([^\]]*)\]\(([^)]+)\)/g, '<img src="$2" alt="$1" style="max-width:100%;">')
            // 链接 [text](url)
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank">$1</a>')
            // **粗体**
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            // *斜体*
            .replace(/\*([^*]+)\*/g, '<em>$1</em>')
            // `行内代码`
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            // ~~删除线~~
            .replace(/~~([^~]+)~~/g, '<del>$1</del>');
    }

    // ── TinyMCE 插件 ────────────────────────────
    tinymce.create('tinymce.plugins.HdfzEditorEnhance', {
        init: function (editor) {
            // 监听粘贴事件
            editor.on('PastePreProcess', function (e) {
                var text = e.content;
                // 如果粘贴内容包含 Markdown 特征（#号开头、**加粗**、- 列表等）
                if (/^#{1,6}\s+/.test(text) || /\*\*[^*]+\*\*/.test(text) || /^[-*+]\s+/.test(text)) {
                    e.content = mdToHtml(text);
                }
            });

            // 注册「插入图片」按钮
            editor.addButton('hdfz_insert_image', {
                tooltip: '上传并插入图片',
                icon: 'image',
                onclick: function () {
                    // 用 WordPress media uploader
                    if (typeof wp !== 'undefined' && wp.media) {
                        var frame = wp.media({
                            title: '上传并插入图片',
                            multiple: false,
                            library: { type: 'image' },
                            button: { text: '插入到编辑器' }
                        });
                        frame.on('select', function () {
                            var attachment = frame.state().get('selection').first().toJSON();
                            var imgHtml = '<img src="' + attachment.url + '" alt="' + (attachment.alt || '') + '" style="max-width:100%;">';
                            editor.insertContent(imgHtml);
                        });
                        frame.open();
                    }
                }
            });

            // 注册「拖放图片」自动上传
            editor.on('drop', function (e) {
                // 默认行为已由 WordPress 处理，无需额外代码
            });
        }
    });

    // 注册插件
    tinymce.PluginManager.add('hdfz_editor_enhance', tinymce.plugins.HdfzEditorEnhance);
})();
