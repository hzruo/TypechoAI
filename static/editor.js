/**
 * Typecho AI 编辑器辅助功能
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
        // 创建 AI 工具栏
        createAIToolbar();
    }

    /**
     * 创建 AI 工具栏
     */
    function createAIToolbar() {
        // 查找编辑器容器
        const editor = document.getElementById('text') || document.getElementById('textarea');
        if (!editor) {
            console.warn('未找到编辑器元素');
            return;
        }

        // 创建工具栏容器
        const toolbar = document.createElement('div');
        toolbar.className = 'typecho-ai-toolbar';
        toolbar.innerHTML = `
            <div class="ai-toolbar-title">🤖 AI 助手</div>
            <div class="ai-toolbar-buttons">
                <button type="button" class="ai-btn" data-action="summary" title="总结选中内容">
                    <span class="ai-icon">📝</span> 总结
                </button>
                <button type="button" class="ai-btn" data-action="rewrite" title="改写选中内容">
                    <span class="ai-icon">✏️</span> 改写
                </button>
                <button type="button" class="ai-btn" data-action="continue" title="续写内容">
                    <span class="ai-icon">➕</span> 续写
                </button>
                <button type="button" class="ai-btn" data-action="optimize" title="优化选中内容">
                    <span class="ai-icon">✨</span> 优化
                </button>
                <button type="button" class="ai-btn" data-action="translate" title="翻译选中内容">
                    <span class="ai-icon">🌐</span> 翻译
                </button>
            </div>
        `;

        // 插入工具栏
        editor.parentNode.insertBefore(toolbar, editor);

        // 绑定按钮事件
        const buttons = toolbar.querySelectorAll('.ai-btn');
        buttons.forEach(btn => {
            btn.addEventListener('click', handleAIAction);
        });
    }

    /**
     * 处理 AI 操作
     */
    function handleAIAction(e) {
        e.preventDefault();
        const action = this.dataset.action;
        const editor = document.getElementById('text') || document.getElementById('textarea');
        
        if (!editor) {
            alert('未找到编辑器');
            return;
        }

        // 获取选中的文本或全部内容
        let content = '';
        const start = editor.selectionStart;
        const end = editor.selectionEnd;
        
        if (start !== end) {
            content = editor.value.substring(start, end);
        } else {
            content = editor.value;
        }

        if (!content.trim()) {
            alert('请选择要处理的内容或在编辑器中输入内容');
            return;
        }

        // 如果是翻译，询问目标语言
        let targetLang = 'en';
        if (action === 'translate') {
            targetLang = prompt('请选择目标语言：\nen - 英文\nzh - 中文\nja - 日文\nko - 韩文\nfr - 法文\nde - 德文\nes - 西班牙文', 'en');
            if (!targetLang) return;
        }

        // 显示加载状态
        const originalText = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<span class="ai-loading">⏳</span> 处理中...';

        // 调用 API
        callAI(action, content, targetLang)
            .then(result => {
                if (result.success) {
                    handleAIResult(editor, start, end, result.content, action);
                } else {
                    alert('AI 处理失败: ' + result.message);
                }
            })
            .catch(error => {
                alert('请求失败: ' + error.message);
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            });
    }

    /**
     * 处理 AI 返回结果
     */
    function handleAIResult(editor, start, end, content, action) {
        const hasSelection = start !== end;
        
        if (action === 'continue') {
            // 续写：在光标位置或末尾插入
            const insertPos = end || editor.value.length;
            editor.value = editor.value.substring(0, insertPos) + 
                          '\n\n' + content + 
                          editor.value.substring(insertPos);
            editor.selectionStart = insertPos + 2;
            editor.selectionEnd = insertPos + 2 + content.length;
        } else if (hasSelection) {
            // 有选中内容：替换选中部分
            editor.value = editor.value.substring(0, start) + 
                          content + 
                          editor.value.substring(end);
            editor.selectionStart = start;
            editor.selectionEnd = start + content.length;
        } else {
            // 无选中内容：显示对话框供用户选择
            showResultDialog(content, action, editor);
        }

        // 触发 change 事件
        editor.dispatchEvent(new Event('change', { bubbles: true }));
        editor.focus();
    }

    /**
     * 显示结果对话框
     */
    function showResultDialog(content, action, editor) {
        const dialog = document.createElement('div');
        dialog.className = 'typecho-ai-dialog';
        dialog.innerHTML = `
            <div class="ai-dialog-overlay"></div>
            <div class="ai-dialog-content">
                <div class="ai-dialog-header">
                    <h3>AI 处理结果</h3>
                    <button class="ai-dialog-close" onclick="this.closest('.typecho-ai-dialog').remove()">×</button>
                </div>
                <div class="ai-dialog-body">
                    <textarea class="ai-result-text" readonly>${escapeHtml(content)}</textarea>
                </div>
                <div class="ai-dialog-footer">
                    <button class="ai-btn-primary" onclick="TypechoAI.insertResult(this)">插入到编辑器</button>
                    <button class="ai-btn-secondary" onclick="TypechoAI.replaceAll(this)">替换全部内容</button>
                    <button class="ai-btn-secondary" onclick="TypechoAI.copyResult(this)">复制结果</button>
                    <button class="ai-btn-secondary" onclick="this.closest('.typecho-ai-dialog').remove()">关闭</button>
                </div>
            </div>
        `;
        document.body.appendChild(dialog);

        // 点击遮罩关闭
        dialog.querySelector('.ai-dialog-overlay').addEventListener('click', () => {
            dialog.remove();
        });
    }

    /**
     * 插入结果到编辑器
     */
    window.TypechoAI = window.TypechoAI || {};
    window.TypechoAI.insertResult = function(btn) {
        const dialog = btn.closest('.typecho-ai-dialog');
        const content = dialog.querySelector('.ai-result-text').value;
        const editor = document.getElementById('text') || document.getElementById('textarea');
        
        if (editor) {
            const pos = editor.selectionStart;
            editor.value = editor.value.substring(0, pos) + 
                          '\n\n' + content + 
                          editor.value.substring(pos);
            editor.dispatchEvent(new Event('change', { bubbles: true }));
            editor.focus();
        }
        
        dialog.remove();
    };

    /**
     * 替换全部内容
     */
    window.TypechoAI.replaceAll = function(btn) {
        if (!confirm('确定要替换全部内容吗？此操作不可撤销！')) {
            return;
        }
        
        const dialog = btn.closest('.typecho-ai-dialog');
        const content = dialog.querySelector('.ai-result-text').value;
        const editor = document.getElementById('text') || document.getElementById('textarea');
        
        if (editor) {
            editor.value = content;
            editor.dispatchEvent(new Event('change', { bubbles: true }));
            editor.focus();
        }
        
        dialog.remove();
    };

    /**
     * 复制结果
     */
    window.TypechoAI.copyResult = function(btn) {
        const dialog = btn.closest('.typecho-ai-dialog');
        const textarea = dialog.querySelector('.ai-result-text');
        
        textarea.select();
        document.execCommand('copy');
        
        const originalText = btn.textContent;
        btn.textContent = '已复制！';
        setTimeout(() => {
            btn.textContent = originalText;
        }, 2000);
    };

    /**
     * 调用 AI API
     */
    function callAI(action, content, lang) {
        const formData = new FormData();
        formData.append('do', action);
        formData.append('content', content);
        if (lang) {
            formData.append('lang', lang);
        }

        return fetch(window.TypechoAI.actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json());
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

