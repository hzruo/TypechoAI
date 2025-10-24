/**
 * Typecho AI 文章总结功能
 */
(function() {
    'use strict';

    // 等待页面加载完成
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        // 自动加载总结（如果用户之前展开过）
        const wasExpanded = localStorage.getItem('typecho-ai-summary-expanded');
        if (wasExpanded === 'true') {
            window.TypechoAI.toggleSummary();
        }
    }

    /**
     * 切换总结显示/隐藏
     */
    window.TypechoAI = window.TypechoAI || {};
    window.TypechoAI.toggleSummary = function() {
        const summaryEl = document.getElementById('typecho-ai-summary');
        if (!summaryEl) return;

        const contentEl = summaryEl.querySelector('.summary-content');
        const toggleBtn = summaryEl.querySelector('.summary-toggle');
        const loadingEl = summaryEl.querySelector('.summary-loading');

        if (contentEl.style.display === 'none') {
            // 展开
            contentEl.style.display = 'block';
            toggleBtn.textContent = '收起';
            localStorage.setItem('typecho-ai-summary-expanded', 'true');

            // 如果还没有加载过，则加载总结
            if (loadingEl && !summaryEl.dataset.loaded) {
                loadSummary(summaryEl);
            }
        } else {
            // 收起
            contentEl.style.display = 'none';
            toggleBtn.textContent = '展开';
            localStorage.setItem('typecho-ai-summary-expanded', 'false');
        }
    };

    /**
     * 加载文章总结
     */
    function loadSummary(summaryEl) {
        const cid = window.TypechoAI.cid || summaryEl.dataset.cid;
        if (!cid) {
            showError(summaryEl, '无法获取文章 ID');
            return;
        }

        // 检查缓存
        const cacheKey = 'typecho-ai-summary-' + cid;
        const cached = sessionStorage.getItem(cacheKey);
        if (cached) {
            showSummary(summaryEl, cached);
            return;
        }

        // 发送请求
        const formData = new FormData();
        formData.append('do', 'getSummary');
        formData.append('cid', cid);

        fetch(window.TypechoAI.actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showSummary(summaryEl, result.content);
                // 缓存结果
                sessionStorage.setItem(cacheKey, result.content);
            } else {
                showError(summaryEl, result.message || 'AI 总结生成失败');
            }
        })
        .catch(error => {
            showError(summaryEl, '网络请求失败: ' + error.message);
        });
    }

    /**
     * 显示总结内容
     */
    function showSummary(summaryEl, content) {
        const contentEl = summaryEl.querySelector('.summary-content');
        contentEl.innerHTML = '<div class="summary-text">' + escapeHtml(content) + '</div>';
        summaryEl.dataset.loaded = 'true';
    }

    /**
     * 显示错误信息
     */
    function showError(summaryEl, message) {
        const contentEl = summaryEl.querySelector('.summary-content');
        contentEl.innerHTML = '<div class="summary-error">⚠️ ' + escapeHtml(message) + '</div>';
        summaryEl.dataset.loaded = 'true';
    }

    /**
     * HTML 转义
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
})();

