/**
 * TinyMCE 插件：插入投票
 * 点击后弹出对话框配置标题/选项/截止时间，创建投票并插入短代码。
 */
(function () {
    tinymce.create('tinymce.plugins.HdfzInlineVote', {
        init: function (editor) {
            editor.addButton('hdfz_inline_vote', {
                tooltip: '插入投票',
                text: '投票',
                icon: false,
                onclick: function () {
                    // 弹出一个简单对话框
                    var win = editor.windowManager.open({
                        title: '新建投票',
                        body: [
                            { type: 'textbox', name: 'title', label: '投票标题', multiline: false, minHeight: 30 },
                            { type: 'textbox', name: 'options', label: '选项（每行一个）', multiline: true, minHeight: 80 },
                            { type: 'textbox', name: 'deadline', label: '截止时间（选填，如 2026-12-31T23:59）', multiline: false },
                        ],
                        onsubmit: function (e) {
                            var data = e.data;
                            if (!data.title || !data.options) {
                                alert('标题和选项不能为空');
                                return;
                            }
                            // 通过 AJAX 创建投票
                            var fd = new FormData();
                            fd.append('action', 'hdfz_create_inline_vote');
                            fd.append('nonce', tinymce.activeEditor.getParam('hdfzVoteNonce'));
                            fd.append('title', data.title);
                            fd.append('options', data.options);
                            fd.append('deadline', data.deadline || '');
                            fetch(tinymce.activeEditor.getParam('hdfzAjaxUrl'), {
                                method: 'POST',
                                credentials: 'same-origin',
                                body: fd
                            }).then(function (r) { return r.json(); }).then(function (res) {
                                if (res.success) {
                                    editor.insertContent('[hdfz_vote_card id="' + res.data.id + '"]');
                                } else {
                                    alert(res.data || '创建投票失败');
                                }
                            }).catch(function () {
                                alert('创建投票失败，请稍后重试');
                            });
                        }
                    });
                }
            });
        }
    });
    tinymce.PluginManager.add('hdfz_inline_vote', tinymce.plugins.HdfzInlineVote);
})();
