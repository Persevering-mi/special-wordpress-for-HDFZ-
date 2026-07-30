(function ($) {
    'use strict';

    function esc(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    function loginTip() {
        return '<p class="hdfz-vote-login">请<a href="/login/">登录</a>后参与投票。</p>';
    }

    // 渲染结果（已登录、可交互）
    function renderResult($body, d) {
        var status = d.is_ended ? '投票已结束' : '投票进行中';
        var html = '<div class="hdfz-vote-head"><strong>' + status + '</strong>'
            + '<span class="hdfz-vote-meta">共 ' + d.total_voters + ' 人参与'
            + (d.deadline ? ' · 截止 ' + esc(d.deadline) : '')
            + ' · ' + (d.type === 'single' ? '单选' : '多选') + '</span></div>';
        html += '<ul class="hdfz-vote-opts">';
        $.each(d.options, function (i, opt) {
            var pct = d.percent[i] || 0;
            var voted = $.inArray(i, d.user_voted) >= 0;
            html += '<li class="hdfz-opt' + (voted ? ' voted' : '') + '" data-idx="' + i + '">'
                + '<div class="hdfz-bar" style="width:' + pct + '%"></div>'
                + '<span class="hdfz-opt-label">' + esc(opt) + '</span>'
                + '<span class="hdfz-opt-pct">' + pct + '% (' + d.counts[i] + ')</span>'
                + '</li>';
        });
        html += '</ul>';
        if (d.user_voted.length) {
            var names = d.user_voted.map(function (i) { return esc(d.options[i]); });
            html += '<p class="hdfz-voted-tip">您已投：' + names.join('、') + '</p>';
        } else if (!d.is_ended) {
            html += '<p class="hdfz-vote-hint">点击选项参与投票' + (d.type === 'multi' ? '（可多选）' : '') + '</p>';
        }
        $body.html(html);
        $body.closest('.hdfz-vote').toggleClass('multi-mode', d.type === 'multi');
    }

    // 加载单个投票卡片（shortcode 或列表点击）
    function loadVote($box, voteId) {
        var $body = $box.find('.hdfz-vote-body');
        $body.html('<p style="color:#888">加载中…</p>');
        $.post(hdfzVote.ajax, {
            action: 'hdfz_vote_result',
            nonce: hdfzVote.nonce,
            vote_id: voteId
        }, function (r) {
            if (r.success) {
                renderResult($body, r.data);
            } else if (r.data && r.data.msg) {
                $body.html('<p style="color:#c00">' + esc(r.data.msg) + '</p>');
            } else {
                $body.html(loginTip());
            }
        }).fail(function () {
            $body.html(loginTip());
        });
    }

    $(function () {
        // ---- shortcode 嵌入：每个 .hdfz-vote 自动加载 ----
        $('.hdfz-vote').each(function () {
            var $box = $(this);
            var id = $box.data('vote-id');
            if (id) loadVote($box, id);
        });

        // ---- 列表页 ----
        function loadList() {
            var $list = $('#hdfz-votes-list');
            if (!$list.length) return;
            var status = $('#hdfz-filter-status').val() || 'all';
            var sort = $('#hdfz-filter-sort').val() || 'latest';
            $list.html('<p style="color:#888">加载中…</p>');
            $.get(hdfzVote.ajax, {
                action: 'hdfz_list_votes',
                status: status,
                sort: sort
            }, function (r) {
                if (!r.success || !r.data.votes.length) {
                    $list.html('<p style="color:#888">暂无投票。</p>');
                    return;
                }
                var html = '';
                $.each(r.data.votes, function (_, v) {
                    html += '<div class="hdfz-vote hdfz-vote-card" data-vote-id="' + v.id + '">'
                        + '<div class="hdfz-vote-card-head"><strong>' + esc(v.title) + '</strong>'
                        + '<span class="hdfz-vote-tag">' + (v.is_ended ? '已结束' : '进行中') + ' · '
                        + (v.type === 'single' ? '单选' : '多选') + ' · ' + v.total_voters + ' 人</span></div>'
                        + '<div class="hdfz-vote-body"><p style="color:#888">点击「参与」查看详情</p></div>'
                        + '<button class="hdfz-vote-open" data-vote-id="' + v.id + '">参与 / 查看</button>'
                        + '</div>';
                });
                $list.html(html);
            });
        }

        if ($('#hdfz-votes-list').length) {
            loadList();
            $('#hdfz-filter-status, #hdfz-filter-sort').on('change', loadList);
        }

        // 列表卡片"参与"按钮
        $(document).on('click', '.hdfz-vote-open', function () {
            var id = $(this).data('vote-id');
            var $card = $(this).closest('.hdfz-vote-card');
            loadVote($card, id);
            $('html,body').animate({ scrollTop: $card.offset().top - 80 }, 300);
        });

        // 选项点击 → 投票（事件委托，支持多选累加）
        $(document).on('click', '.hdfz-vote .hdfz-opt', function () {
            var $opt = $(this);
            var $box = $opt.closest('.hdfz-vote');
            var voteId = $box.data('vote-id');
            if (!$box.data('type')) {
                // 首次点击时拉取类型（从已渲染 data 推断）
            }
            var $body = $box.find('.hdfz-vote-body');
            // 收集当前已选中（多选高亮）+ 本次点击
            if ($box.hasClass('multi-mode')) {
                $opt.toggleClass('picked');
                var picks = [];
                $box.find('.hdfz-opt.picked').each(function () { picks.push($(this).data('idx')); });
                castVote($box, voteId, picks);
            } else {
                castVote($box, voteId, [$opt.data('idx')]);
            }
        });

        function castVote($box, voteId, idxArr) {
            var $body = $box.find('.hdfz-vote-body');
            $body.css('opacity', 0.6);
            $.post(hdfzVote.ajax, {
                action: 'hdfz_cast_vote',
                nonce: hdfzVote.nonce,
                vote_id: voteId,
                option_idx: idxArr
            }, function (r) {
                $body.css('opacity', 1);
                if (r.success) {
                    renderResult($body, r.data);
                } else if (r.data && r.data.msg) {
                    alert(r.data.msg);
                    // 刷新结果（保持原状态）
                    loadVote($box, voteId);
                } else {
                    alert('投票失败，请先登录');
                }
            }).fail(function () {
                $body.css('opacity', 1);
                alert('网络错误，请重试');
            });
        }

        // 注：发起投票已移到后端（wp-admin/post-new.php?post_type=hdfz_vote）
        // 前端仅保留参与投票交互。
    });
})(jQuery);
