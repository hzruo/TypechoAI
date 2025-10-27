/**
 * Typecho AI 编辑器辅助功能
 * @version 1.0.1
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
                <button type="button" class="ai-btn" data-action="generateSummary" title="生成摘要并保存到摘要字段">
                    <span class="ai-icon">📋</span> 摘要
                </button>
                <button type="button" class="ai-btn" data-action="generateTags" title="生成文章标签">
                    <span class="ai-icon">🏷️</span> 标签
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
            
            <!-- 翻译语言选择弹窗 -->
            <div id="translate-modal" class="ai-modal" style="display: none;">
                <div class="ai-modal-content">
                    <div class="ai-modal-header">
                        <h3>选择翻译语言</h3>
                        <span class="ai-modal-close">&times;</span>
                    </div>
                    <div class="ai-modal-body">
                        <select id="translate-lang" class="ai-select">
                            <option value="en">英文 (English)</option>
                            <option value="zh">中文 (Chinese)</option>
                            <option value="ja">日文 (Japanese)</option>
                            <option value="ko">韩文 (Korean)</option>
                            <option value="fr">法文 (French)</option>
                            <option value="de">德文 (German)</option>
                            <option value="es">西班牙文 (Spanish)</option>
                            <option value="ru">俄文 (Russian)</option>
                            <option value="ar">阿拉伯文 (Arabic)</option>
                        </select>
                    </div>
                    <div class="ai-modal-footer">
                        <button type="button" class="ai-modal-btn ai-modal-cancel">取消</button>
                        <button type="button" class="ai-modal-btn ai-modal-confirm">确定</button>
                    </div>
                </div>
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

        // 特殊处理生成文章总结
        if (action === 'generateSummary') {
            handleGenerateSummary(this, editor);
            return;
        }
        
        if (action === 'generateTags') {
            handleGenerateTags(this, editor);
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

        // 如果是翻译，显示语言选择弹窗
        if (action === 'translate') {
            showTranslateModal(this, editor, start, end, content);
            return;
        }
        
        let targetLang = null;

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
     * 显示翻译语言选择弹窗
     */
    function showTranslateModal(button, editor, start, end, content) {
        const modal = document.getElementById('translate-modal');
        const select = document.getElementById('translate-lang');
        const closeBtn = modal.querySelector('.ai-modal-close');
        const cancelBtn = modal.querySelector('.ai-modal-cancel');
        const confirmBtn = modal.querySelector('.ai-modal-confirm');
        
        // 显示弹窗
        modal.style.display = 'flex';
        
        // 关闭弹窗函数
        const closeModal = () => {
            modal.style.display = 'none';
        };
        
        // 绑定关闭事件
        closeBtn.onclick = closeModal;
        cancelBtn.onclick = closeModal;
        
        // 点击背景关闭
        modal.onclick = (e) => {
            if (e.target === modal) {
                closeModal();
            }
        };
        
        // 确定按钮
        confirmBtn.onclick = () => {
            const targetLang = select.value;
            closeModal();
            
            // 显示加载状态
            const originalText = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="ai-loading">⏳</span> 翻译中...';
            
            // 调用翻译API
            callAI('translate', content, targetLang)
                .then(result => {
                    if (result.success) {
                        handleAIResult(editor, start, end, result.content, 'translate');
                    } else {
                        alert('翻译失败: ' + result.message);
                    }
                })
                .catch(error => {
                    alert('请求失败: ' + error.message);
                })
                .finally(() => {
                    button.disabled = false;
                    button.innerHTML = originalText;
                });
        };
    }

    /**
     * 处理生成文章总结
     */
    function handleGenerateSummary(button, editor) {
        const content = editor.value.trim();
        if (!content) {
            alert('请先输入文章内容');
            return;
        }

        // 获取文章标题
        const titleField = document.getElementById('title');
        const title = titleField ? titleField.value.trim() : '';

        // 获取文章ID（如果是编辑现有文章）
        const cidInput = document.querySelector('input[name="cid"]');
        const cid = cidInput ? cidInput.value : '';

        // 显示加载状态
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="ai-loading">⏳</span> 生成中...';

        // 调用生成总结API
        const formData = new FormData();
        formData.append('do', 'generateSummary');
        formData.append('content', content);
        formData.append('title', title);
        if (cid) {
            formData.append('cid', cid);
        }


        fetch(window.TypechoAI.actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            
            // 即使是500错误也要读取响应内容来调试
            return response.text().then(text => {
                if (!response.ok) {
                    console.error('服务器错误响应:', text);
                    throw new Error(`HTTP ${response.status}: ${response.statusText}. 响应内容: ${text.substring(0, 500)}`);
                }
                return text;
            });
        })
        .then(text => {
            try {
                const result = JSON.parse(text);
                
                if (result.success) {
                    // 尝试多种摘要字段选择器，包括自定义字段
                    let summaryField = document.getElementById('summary') || 
                                      document.querySelector('textarea[name="summary"]') ||
                                      document.querySelector('#summary') ||
                                      document.querySelector('textarea[name="fields[summaryContent]"]') ||
                                      document.querySelector('textarea[name*="summary"]') ||
                                      document.querySelector('textarea[name*="Summary"]') ||
                                      document.querySelector('.summary-field') ||
                                      document.querySelector('textarea[placeholder*="摘要"]') ||
                                      document.querySelector('textarea[placeholder*="summary"]');
                    
                    
                    if (summaryField) {
                        // 编辑器中显示纯内容（不带前缀），但后台会保存带前缀的版本
                        if (forceUpdateField(summaryField, result.content)) {
                            showSuccessMessage('✅ 摘要已自动生成并填入摘要字段！后台已保存AI标记。');
                        } else {
                            showSuccessMessage('✅ 摘要已生成，但可能需要手动保存！');
                        }
                    } else {
                        // 如果没有摘要字段，显示提示
                        showSuccessMessage('✅ 摘要已生成！内容：' + result.content.substring(0, 50) + '...');
                    }
                } else {
                    alert('生成摘要失败: ' + result.message);
                }
            } catch (parseError) {
                console.error('JSON解析失败:', parseError);
                alert('服务器返回了无效的响应格式。响应内容: ' + text.substring(0, 200));
            }
        })
        .catch(error => {
            alert('请求失败: ' + error.message);
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = originalText;
        });
    }

    /**
     * 处理生成标签
     */
    function handleGenerateTags(button, editor) {
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="ai-icon">⏳</span> 生成中...';

        // 获取文章内容和标题
        const content = editor.value;
        const titleElement = document.getElementById('title') || document.querySelector('input[name="title"]');
        const title = titleElement ? titleElement.value : '';

        if (!content.trim()) {
            alert('请先输入文章内容');
            button.disabled = false;
            button.innerHTML = originalText;
            return;
        }

        const formData = new FormData();
        formData.append('do', 'generateTags');
        formData.append('content', content);
        formData.append('title', title);

        fetch(window.TypechoAI.actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // 自动将标签填入标签字段 - 尝试多种选择器，包括token input
                let tagsField = document.getElementById('tags') || 
                               document.querySelector('input[name="tags"]') ||
                               document.querySelector('#tags') ||
                               document.querySelector('#token-input-tags') ||
                               document.querySelector('.token-input-input-token input') ||
                               document.querySelector('.tags-input') ||
                               document.querySelector('input[placeholder*="标签"]') ||
                               document.querySelector('input[placeholder*="tag"]');
                
                
                if (tagsField) {
                    // 检查是否使用了token input
                    const tokenContainer = document.querySelector('.token-input-list');
                    
                    if (tokenContainer) {
                        // 清理标签内容
                        let cleanTags = result.content.trim();
                        
                        // 移除可能的前缀
                        cleanTags = cleanTags.replace(/^(标签[:：]?|tags[:：]?|关键词[:：]?)/i, '');
                        
                        // 确保使用英文逗号
                        cleanTags = cleanTags.replace(/，/g, ',');
                        
                        // 使用token input方式添加标签
                        if (addTokenInputTags(cleanTags)) {
                            showSuccessMessage('✅ 文章标签已自动生成并添加到标签字段！');
                        } else {
                            showSuccessMessage('✅ 标签已生成，但添加失败，请手动添加！');
                        }
                    } else {
                        // 传统标签字段处理
                        
                        // 如果标签字段是隐藏的，尝试显示它
                        if (tagsField.style.display === 'none') {
                            tagsField.style.display = '';
                        }
                        
                        // 如果已有标签，追加新标签
                        const existingTags = tagsField.value.trim();
                        const newTags = result.content.trim();
                        const finalTags = existingTags ? existingTags + ',' + newTags : newTags;
                        
                        // 使用统一的字段更新函数
                        if (forceUpdateField(tagsField, finalTags)) {
                            // 额外的标签特定处理
                            setTimeout(() => {
                                // 强制更新标签显示 - 查找标签显示区域并手动更新
                                const tagsDisplay = document.querySelector('.tag-list') || 
                                                   document.querySelector('.tags-display') ||
                                                   document.querySelector('[class*="tag"]');
                                
                                if (tagsDisplay) {
                                    // 触发标签区域的更新
                                    const updateEvent = new CustomEvent('tagsUpdated', { 
                                        detail: { tags: finalTags },
                                        bubbles: true 
                                    });
                                    tagsDisplay.dispatchEvent(updateEvent);
                                }
                                
                                // 再次触发change事件，确保Typecho识别更改
                                tagsField.dispatchEvent(new Event('change', { bubbles: true }));
                            }, 200);
                            
                            showSuccessMessage('✅ 文章标签已自动生成并添加到标签字段！');
                        } else {
                            showSuccessMessage('✅ 标签已生成，但可能需要手动保存！');
                        }
                    }
                } else {
                    // 如果没有标签字段，显示结果对话框
                    showTagsDialog(result.content);
                }
            } else {
                alert('生成文章标签失败: ' + result.message);
            }
        })
        .catch(error => {
            alert('请求失败: ' + error.message);
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = originalText;
        });
    }

    /**
     * 显示标签对话框
     */
    function showTagsDialog(tags) {
        const dialog = document.createElement('div');
        dialog.className = 'typecho-ai-dialog';
        dialog.innerHTML = `
            <div class="ai-dialog-overlay"></div>
            <div class="ai-dialog-content">
                <div class="ai-dialog-header">
                    <h3>🏷️ 文章标签已生成</h3>
                    <button class="ai-dialog-close" onclick="this.closest('.typecho-ai-dialog').remove()">×</button>
                </div>
                <div class="ai-dialog-body">
                    <p style="margin-bottom: 10px; color: #666;">生成的标签：</p>
                    <input type="text" class="ai-result-text" value="${escapeHtml(tags)}" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                <div class="ai-dialog-footer">
                    <button class="ai-btn-primary" onclick="TypechoAI.copyTags(this)">复制标签</button>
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
     * 处理token input标签添加
     */
    function addTokenInputTags(tags) {
        // 查找token input容器
        const tokenContainer = document.querySelector('.token-input-list');
        const hiddenTagsField = document.querySelector('input[name="tags"]');
        
        if (!tokenContainer || !hiddenTagsField) return false;
        
        // 分割标签 - 支持多种分隔符
        let tagArray;
        if (tags.includes(',')) {
            tagArray = tags.split(',').map(tag => tag.trim()).filter(tag => tag);
        } else if (tags.includes('，')) {
            tagArray = tags.split('，').map(tag => tag.trim()).filter(tag => tag);
        } else if (tags.includes('\n')) {
            tagArray = tags.split('\n').map(tag => tag.trim()).filter(tag => tag);
        } else {
            // 如果没有明显分隔符，尝试按空格分割（但保留中文词组）
            tagArray = [tags.trim()];
        }
        
        tagArray.forEach(tag => {
            // 检查标签是否已存在
            const existingTokens = tokenContainer.querySelectorAll('.token-input-token p');
            const tagExists = Array.from(existingTokens).some(token => token.textContent.trim() === tag);
            
            if (!tagExists) {
                // 创建新的token元素
                const tokenElement = document.createElement('li');
                tokenElement.className = 'token-input-token';
                tokenElement.innerHTML = `
                    <p>${tag}</p>
                    <span class="token-input-delete-token">×</span>
                `;
                
                // 插入到输入框前面
                const inputToken = tokenContainer.querySelector('.token-input-input-token');
                if (inputToken) {
                    tokenContainer.insertBefore(tokenElement, inputToken);
                }
                
                // 添加删除事件
                const deleteBtn = tokenElement.querySelector('.token-input-delete-token');
                if (deleteBtn) {
                    deleteBtn.addEventListener('click', () => {
                        tokenElement.remove();
                        updateHiddenTagsField();
                    });
                }
            }
        });
        
        // 更新隐藏字段
        updateHiddenTagsField();
        return true;
        
        function updateHiddenTagsField() {
            const tokens = tokenContainer.querySelectorAll('.token-input-token p');
            const tags = Array.from(tokens).map(token => token.textContent.trim());
            hiddenTagsField.value = tags.join(',');
            
            // 触发change事件
            hiddenTagsField.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    /**
     * 强制更新表单字段并触发所有可能的事件
     */
    function forceUpdateField(field, value) {
        if (!field) return false;
        
        // 设置值
        field.value = value;
        
        // 触发所有可能的事件
        const events = ['input', 'change', 'blur', 'keyup', 'keydown'];
        events.forEach(eventType => {
            field.dispatchEvent(new Event(eventType, { bubbles: true }));
        });
        
        // jQuery事件（如果存在）
        if (typeof jQuery !== 'undefined' && jQuery(field).length) {
            jQuery(field).trigger('change').trigger('input').trigger('blur').trigger('keyup');
        }
        
        // 焦点操作
        field.focus();
        setTimeout(() => {
            field.blur();
            // 延迟再次触发change事件
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }, 150);
        
        return true;
    }

    /**
     * 显示成功消息
     */
    function showSuccessMessage(message) {
        // 移除已存在的提示
        const existingToast = document.querySelector('.ai-success-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // 创建成功提示
        const toast = document.createElement('div');
        toast.className = 'ai-success-toast';
        toast.innerHTML = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #46a546;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            font-size: 14px;
            max-width: 400px;
            animation: slideInRight 0.3s ease;
        `;

        // 添加动画样式
        if (!document.querySelector('#ai-toast-styles')) {
            const style = document.createElement('style');
            style.id = 'ai-toast-styles';
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }

        document.body.appendChild(toast);

        // 3秒后自动消失
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.remove();
                }
            }, 300);
        }, 3000);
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
            return; // 对话框中会单独触发事件
        }

        // 触发多种事件以确保预览更新
        triggerEditorUpdate(editor);
        editor.focus();
    }
    
    /**
     * 触发编辑器更新（包括预览）
     */
    function triggerEditorUpdate(editor) {
        // 触发所有可能的事件
        const events = ['input', 'change', 'keyup', 'blur'];
        events.forEach(eventType => {
            editor.dispatchEvent(new Event(eventType, { bubbles: true }));
        });
        
        // 如果有jQuery，也触发jQuery事件
        if (typeof jQuery !== 'undefined' && jQuery(editor).length) {
            jQuery(editor).trigger('input').trigger('change').trigger('keyup');
        }
        
        // 触发Typecho的预览更新
        if (typeof autoSave !== 'undefined' && autoSave.previewUrl) {
            // 延迟触发预览更新
            setTimeout(() => {
                editor.dispatchEvent(new Event('input', { bubbles: true }));
            }, 100);
        }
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

// 全局函数（供HTML onclick使用）
window.TypechoAI = window.TypechoAI || {};

/**
 * 插入结果到编辑器
 */
window.TypechoAI.insertResult = function(btn) {
    const dialog = btn.closest('.typecho-ai-dialog');
    const content = dialog.querySelector('.ai-result-text').value;
    const editor = document.getElementById('text') || document.getElementById('textarea');
    
    if (editor) {
        const pos = editor.selectionStart;
        editor.value = editor.value.substring(0, pos) + 
                      '\n\n' + content + 
                      editor.value.substring(pos);
        
        // 触发更新事件
        const events = ['input', 'change', 'keyup'];
        events.forEach(eventType => {
            editor.dispatchEvent(new Event(eventType, { bubbles: true }));
        });
        
        // jQuery事件
        if (typeof jQuery !== 'undefined' && jQuery(editor).length) {
            jQuery(editor).trigger('input').trigger('change');
        }
        
        editor.focus();
    }
    
    dialog.remove();
};

/**
 * 替换全部内容
 */
window.TypechoAI.replaceAll = function(btn) {
    const dialog = btn.closest('.typecho-ai-dialog');
    const content = dialog.querySelector('.ai-result-text').value;
    const editor = document.getElementById('text') || document.getElementById('textarea');
    
    // 显示自定义确认弹窗
    showConfirmDialog(
        '确定要替换全部内容吗？',
        '此操作不可撤销！',
        () => {
            // 确认后执行替换
            if (editor) {
                editor.value = content;
                
                // 触发更新事件
                const events = ['input', 'change', 'keyup'];
                events.forEach(eventType => {
                    editor.dispatchEvent(new Event(eventType, { bubbles: true }));
                });
                
                // jQuery事件
                if (typeof jQuery !== 'undefined' && jQuery(editor).length) {
                    jQuery(editor).trigger('input').trigger('change');
                }
                
                editor.focus();
            }
            dialog.remove();
        }
    );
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
 * 复制标签
 */
window.TypechoAI.copyTags = function(btn) {
    const dialog = btn.closest('.typecho-ai-dialog');
    const input = dialog.querySelector('.ai-result-text');
    
    input.select();
    document.execCommand('copy');
    
    const originalText = btn.textContent;
    btn.textContent = '已复制！';
    setTimeout(() => {
        btn.textContent = originalText;
    }, 2000);
};

/**
 * 显示自定义确认弹窗
 */
function showConfirmDialog(title, message, onConfirm) {
    const confirmDialog = document.createElement('div');
    confirmDialog.className = 'ai-confirm-dialog';
    confirmDialog.innerHTML = `
        <div class="ai-confirm-overlay"></div>
        <div class="ai-confirm-content">
            <div class="ai-confirm-header">
                <h3>${title}</h3>
            </div>
            <div class="ai-confirm-body">
                <p>${message}</p>
            </div>
            <div class="ai-confirm-footer">
                <button class="ai-confirm-btn ai-confirm-cancel">取消</button>
                <button class="ai-confirm-btn ai-confirm-ok">确定</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(confirmDialog);
    
    // 关闭弹窗
    const closeDialog = () => {
        confirmDialog.remove();
    };
    
    // 取消按钮
    confirmDialog.querySelector('.ai-confirm-cancel').onclick = closeDialog;
    
    // 确定按钮
    confirmDialog.querySelector('.ai-confirm-ok').onclick = () => {
        closeDialog();
        if (onConfirm) onConfirm();
    };
    
    // 点击背景关闭
    confirmDialog.querySelector('.ai-confirm-overlay').onclick = closeDialog;
}

// Version: 1.0.1
