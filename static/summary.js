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
        // 自动加载总结
        const summaryEl = document.getElementById('typecho-ai-summary');
        if (summaryEl) {
            loadSummary(summaryEl);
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

        // 显示美观的加载状态
        const loadingEl = summaryEl.querySelector('.summary-loading');
        if (loadingEl) {
            loadingEl.innerHTML = '<div class="loading-spinner"></div><span class="loading-text">正在生成摘要</span>';
        }

        // 发送请求获取总结（后端会自动判断是否需要生成）
        const formData = new FormData();
        formData.append('do', 'getSummary');
        formData.append('cid', cid);


        fetch(window.TypechoAI.actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            return response.json();
        })
        .then(result => {
            
            if (result.success) {
                showSummary(summaryEl, result.content);
            } else {
                showError(summaryEl, result.message || 'AI 总结获取失败');
            }
        })
        .catch(error => {
            showError(summaryEl, '网络请求失败: ' + error.message);
        });
    }

    /**
     * 清除加载动画
     */
    function clearLoadingAnimation(summaryEl) {
        const loadingInterval = summaryEl.dataset.loadingInterval;
        if (loadingInterval) {
            clearInterval(parseInt(loadingInterval));
            delete summaryEl.dataset.loadingInterval;
        }
    }

    /**
     * 显示生成提示
     */
    function showGenerationNotice(summaryEl) {
        const contentEl = summaryEl.querySelector('.summary-content');
        const notice = document.createElement('div');
        notice.className = 'summary-generation-notice';
        notice.innerHTML = '✨ 首次访问，AI 总结已自动生成并保存';
        notice.style.cssText = `
            background: #e8f5e8;
            color: #2d5a2d;
            padding: 8px 12px;
            margin-bottom: 10px;
            border-radius: 4px;
            font-size: 12px;
            text-align: center;
            animation: fadeIn 0.3s ease;
        `;
        
        contentEl.insertBefore(notice, contentEl.firstChild);
        
        // 3秒后移除提示
        setTimeout(() => {
            if (notice.parentNode) {
                notice.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => {
                    if (notice.parentNode) {
                        notice.remove();
                    }
                }, 300);
            }
        }, 3000);
    }

    /**
     * 显示总结内容
     */
    function showSummary(summaryEl, content) {
        const contentEl = summaryEl.querySelector('.summary-content');
        const textDiv = document.createElement('div');
        textDiv.className = 'summary-text';
        contentEl.innerHTML = '';
        contentEl.appendChild(textDiv);
        
        // 根据配置决定是否使用打字机效果
        const useTypewriter = window.TypechoAI && window.TypechoAI.typewriterEffect === 1;
        
        if (useTypewriter) {
            // 启动打字机效果，速度更快
            typewriterEffect(textDiv, content, 30); // 30ms间隔，更快
        } else {
            // 直接显示内容
            textDiv.textContent = content;
        }
        
        summaryEl.dataset.loaded = 'true';
    }

    /**
     * 打字机效果
     */
    function typewriterEffect(element, text, speed = 50) {
        element.innerHTML = '';
        let index = 0;
        let isSkipped = false;
        
        // 添加跳过提示
        const skipHint = document.createElement('div');
        skipHint.className = 'typewriter-skip-hint';
        skipHint.innerHTML = '💡 点击跳过动画';
        skipHint.style.cssText = `
            position: absolute;
            top: -25px;
            right: 0;
            font-size: 11px;
            color: var(--ai-summary-text-secondary, #999);
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        `;
        element.style.position = 'relative';
        element.appendChild(skipHint);
        
        // 添加光标
        const cursor = document.createElement('span');
        cursor.className = 'typewriter-cursor';
        cursor.textContent = '|';
        cursor.style.cssText = `
            animation: blink 1s infinite;
            color: var(--ai-summary-text, #666);
            font-weight: normal;
        `;
        element.appendChild(cursor);
        
        // 跳过功能
        function skipAnimation() {
            if (!isSkipped) {
                isSkipped = true;
                element.innerHTML = '';
                element.textContent = text;
                skipHint.remove();
            }
        }
        
        // 绑定跳过事件
        skipHint.addEventListener('click', skipAnimation);
        element.addEventListener('click', skipAnimation);
        
        // 添加光标闪烁动画样式
        if (!document.querySelector('#typewriter-styles')) {
            const style = document.createElement('style');
            style.id = 'typewriter-styles';
            style.textContent = `
                @keyframes blink {
                    0%, 50% { opacity: 1; }
                    51%, 100% { opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }
        
        function typeChar() {
            if (isSkipped) {
                return; // 如果被跳过，停止打字
            }
            
            if (index < text.length) {
                const char = text.charAt(index);
                
                // 在光标前插入字符
                const textNode = document.createTextNode(char);
                element.insertBefore(textNode, cursor);
                index++;
                
                // 根据字符类型调整速度
                let nextSpeed = speed;
                if (char === '。' || char === '！' || char === '？' || char === '.') {
                    nextSpeed = speed * 2; // 句号停顿，但不要太久
                } else if (char === '，' || char === '；' || char === ',') {
                    nextSpeed = speed * 1.2; // 逗号稍作停顿
                } else if (char === ' ') {
                    nextSpeed = speed * 0.3; // 空格更快
                }
                
                setTimeout(typeChar, nextSpeed);
            } else {
                // 打字完成，移除光标和跳过提示
                setTimeout(() => {
                    if (cursor.parentNode) {
                        cursor.remove();
                    }
                    if (skipHint.parentNode) {
                        skipHint.remove();
                    }
                }, 1000);
            }
        }
        
        // 开始打字
        setTimeout(typeChar, 100); // 延迟100ms开始，更快响应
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

