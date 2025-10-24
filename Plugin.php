<?php
namespace TypechoPlugin\TypechoAI;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Form\Element\Textarea;
use Typecho\Widget\Helper\Form\Element\Radio;
use Utils\Helper;
use Widget\Options;

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * Typecho AI 助手插件
 * 
 * @package TypechoAI
 * @author Zoo
 * @version 1.0.0
 * @link https://zoo.vn.kg
 */
class Plugin implements PluginInterface
{
    /**
     * 激活插件方法
     *
     * @access public
     * @return void
     * @throws \Typecho\Plugin\Exception
     */
    public static function activate()
    {
        // 注册 Action 处理 AJAX 请求
        Helper::addAction('typecho-ai', Action::class);
        
        // 在文章编辑页面添加 JS 和 CSS
        \Typecho\Plugin::factory('admin/write-post.php')->bottom = [__CLASS__, 'addEditorAssets'];
        \Typecho\Plugin::factory('admin/write-page.php')->bottom = [__CLASS__, 'addEditorAssets'];
    }

    /**
     * 禁用插件方法
     *
     * @static
     * @access public
     * @return void
     * @throws \Typecho\Plugin\Exception
     */
    public static function deactivate()
    {
        Helper::removeAction('typecho-ai');
    }

    /**
     * 获取插件配置面板
     *
     * @access public
     * @param Form $form 配置面板
     * @return void
     */
    public static function config(Form $form)
    {
        $apiUrl = new Text(
            'apiUrl',
            null,
            'https://api.openai.com/v1/chat/completions',
            _t('API 地址'),
            _t('LLM API 的完整地址，支持 OpenAI 兼容格式的 API（如 OpenAI、Claude、通义千问、DeepSeek 等）')
        );
        $form->addInput($apiUrl->addRule('required', _t('API 地址不能为空')));

        $apiKey = new Text(
            'apiKey',
            null,
            '',
            _t('API Key'),
            _t('你的 LLM API 密钥')
        );
        $form->addInput($apiKey->addRule('required', _t('API Key 不能为空')));

        $model = new Text(
            'model',
            null,
            'gpt-3.5-turbo',
            _t('模型名称'),
            _t('使用的模型名称，如：gpt-4、claude-3-sonnet、qwen-turbo 等')
        );
        $form->addInput($model->addRule('required', _t('模型名称不能为空')));

        $temperature = new Text(
            'temperature',
            null,
            '0.7',
            _t('温度参数'),
            _t('控制输出的随机性，范围 0-2，值越大越随机，建议 0.7')
        );
        $form->addInput($temperature);

        $maxTokens = new Text(
            'maxTokens',
            null,
            '2000',
            _t('最大 Token 数'),
            _t('生成内容的最大长度，建议 1000-4000')
        );
        $form->addInput($maxTokens);

        $enableSummary = new Radio(
            'enableSummary',
            ['1' => _t('启用'), '0' => _t('禁用')],
            '1',
            _t('文章总结功能'),
            _t('是否在文章页面显示 AI 生成的总结')
        );
        $form->addInput($enableSummary);

        $summaryPrompt = new Textarea(
            'summaryPrompt',
            null,
            '请用简洁的语言总结以下文章的核心内容，控制在 200 字以内：',
            _t('总结提示词'),
            _t('用于生成文章总结的提示词模板')
        );
        $form->addInput($summaryPrompt);

        $timeout = new Text(
            'timeout',
            null,
            '30',
            _t('请求超时时间（秒）'),
            _t('API 请求的超时时间，建议 30-60 秒')
        );
        $form->addInput($timeout);
        
        // 输出测试按钮
        self::configTestButton();
    }
    
    /**
     * 输出配置页面的测试按钮
     */
    public static function configTestButton()
    {
        $actionUrl = Helper::security()->getIndex('/action/typecho-ai');
        echo '<div style="margin: 20px 0;">
            <button type="button" id="test-ai-api" class="btn" style="background: #467b96; color: white; border: none; padding: 8px 16px; border-radius: 2px; cursor: pointer; margin-right: 10px;">
                测试 API 连接
            </button>
            <span id="test-result" style="font-size: 13px;"></span>
        </div>
        <script>
        (function() {
            var testBtn = document.getElementById("test-ai-api");
            if (!testBtn) return;
            
            // 获取当前表单的值
            function getCurrentConfig() {
                return {
                    apiUrl: document.querySelector("input[name=\'apiUrl\']").value,
                    apiKey: document.querySelector("input[name=\'apiKey\']").value,
                    model: document.querySelector("input[name=\'model\']").value,
                    temperature: document.querySelector("input[name=\'temperature\']").value,
                    maxTokens: document.querySelector("input[name=\'maxTokens\']").value,
                    timeout: document.querySelector("input[name=\'timeout\']").value
                };
            }
            
            testBtn.addEventListener("click", function() {
                var btn = this;
                var resultSpan = document.getElementById("test-result");
                var config = getCurrentConfig();
                
                // 验证必填项
                if (!config.apiUrl || !config.apiKey || !config.model) {
                    resultSpan.textContent = "❌ 请填写 API 地址、API Key 和模型名称";
                    resultSpan.style.color = "#c43c35";
                    return;
                }
                
                btn.disabled = true;
                btn.textContent = "测试中...";
                resultSpan.textContent = "";
                
                // 发送测试请求（使用当前表单的配置）
                var formData = new FormData();
                formData.append("apiUrl", config.apiUrl);
                formData.append("apiKey", config.apiKey);
                formData.append("model", config.model);
                formData.append("temperature", config.temperature || "0.7");
                formData.append("maxTokens", config.maxTokens || "2000");
                formData.append("timeout", config.timeout || "30");
                
                fetch("' . $actionUrl . '&do=testAPI", {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    btn.disabled = false;
                    btn.textContent = "测试 API 连接";
                    
                    if (data.success) {
                        resultSpan.textContent = "✅ " + data.message;
                        resultSpan.style.color = "#46a546";
                    } else {
                        resultSpan.textContent = "❌ " + data.message;
                        resultSpan.style.color = "#c43c35";
                    }
                })
                .catch(function(error) {
                    btn.disabled = false;
                    btn.textContent = "测试 API 连接";
                    resultSpan.textContent = "❌ 请求失败: " + error.message;
                    resultSpan.style.color = "#c43c35";
                });
            });
        })();
        </script>';
    }

    /**
     * 个人用户的配置面板
     *
     * @access public
     * @param Form $form
     * @return void
     */
    public static function personalConfig(Form $form)
    {
    }

    /**
     * 在编辑器页面添加 JS 和 CSS
     *
     * @access public
     * @return void
     */
    public static function addEditorAssets()
    {
        $options = Options::alloc();
        $pluginUrl = $options->pluginUrl . '/TypechoAI';
        
        // 使用文件修改时间作为版本号，确保缓存更新
        $cssFile = __DIR__ . '/static/editor.css';
        $jsFile = __DIR__ . '/static/editor.js';
        $cssVersion = file_exists($cssFile) ? filemtime($cssFile) : time();
        $jsVersion = file_exists($jsFile) ? filemtime($jsFile) : time();
        
        echo '<link rel="stylesheet" href="' . $pluginUrl . '/static/editor.css?v=' . $cssVersion . '">' . "\n";
        echo '<script src="' . $pluginUrl . '/static/editor.js?v=' . $jsVersion . '"></script>' . "\n";
        echo '<script>
            window.TypechoAI = {
                actionUrl: "' . Helper::security()->getIndex('/action/typecho-ai') . '",
                nonce: "' . Helper::security()->getToken(Helper::security()->getIndex('/action/typecho-ai')) . '"
            };
        </script>' . "\n";
    }

    /**
     * 渲染 AI 总结 HTML（供主题调用）
     *
     * @access public
     * @param int $cid 文章ID
     * @return string
     */
    public static function renderSummary($cid = null)
    {
        $options = Options::alloc();
        $plugin = $options->plugin('TypechoAI');
        
        // 检查是否启用总结功能
        if (!$plugin || $plugin->enableSummary != '1') {
            return '';
        }
        
        // 如果没有传入 cid，尝试从当前文章获取
        if ($cid === null) {
            $archive = \Widget\Archive::alloc();
            if (!$archive->is('single')) {
                return '';
            }
            $cid = $archive->cid;
        }

        $pluginUrl = $options->pluginUrl . '/TypechoAI';
        
        // 使用文件修改时间作为版本号
        $summaryCssFile = __DIR__ . '/static/summary.css';
        $summaryJsFile = __DIR__ . '/static/summary.js';
        $summaryCssVersion = file_exists($summaryCssFile) ? filemtime($summaryCssFile) : time();
        $summaryJsVersion = file_exists($summaryJsFile) ? filemtime($summaryJsFile) : time();
        
        // 获取 action URL（不带安全token参数）
        $baseActionUrl = $options->index . '/action/typecho-ai';
        
        $summaryHtml = '<link rel="stylesheet" href="' . $pluginUrl . '/static/summary.css?v=' . $summaryCssVersion . '">' . "\n";
        $summaryHtml .= '<div id="typecho-ai-summary" class="typecho-ai-summary" data-cid="' . $cid . '">
            <div class="summary-header">
                <h3>📝 AI 文章总结</h3>
                <button class="summary-toggle" onclick="TypechoAI.toggleSummary()">展开</button>
            </div>
            <div class="summary-content" style="display:none;">
                <div class="summary-loading">正在生成总结...</div>
            </div>
        </div>' . "\n";
        
        $summaryHtml .= '<script src="' . $pluginUrl . '/static/summary.js?v=' . $summaryJsVersion . '"></script>' . "\n";
        $summaryHtml .= '<script>
            window.TypechoAI = window.TypechoAI || {};
            TypechoAI.actionUrl = "' . $baseActionUrl . '";
            TypechoAI.cid = ' . $cid . ';
        </script>' . "\n";
        
        return $summaryHtml;
    }
}

