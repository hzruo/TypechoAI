<?php
namespace TypechoPlugin\TypechoAI;

use Typecho\Widget;
use Widget\Options;
use Widget\Base\Contents;

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * AI Action 处理类
 */
class Action extends Widget
{
    /**
     * 处理 AI 请求的入口
     *
     * @access public
     * @return void
     */
    public function execute()
    {
        // 获取操作类型
        $do = $this->request->get('do');
        
        // getSummary 不需要管理员权限（前台访问）
        if ($do === 'getSummary') {
            $this->getSummary();
            return;
        }
        
        // testAPI 需要管理员权限（后台测试）
        if ($do === 'testAPI') {
            $this->widget('Widget\User')->pass('administrator');
            $this->testAPI();
            return;
        }
        
        // 其他操作都需要管理员权限（编辑器功能）
        $this->widget('Widget\User')->pass('administrator');
        $this->on($this->request->is('do=summary'))->summary();
        $this->on($this->request->is('do=rewrite'))->rewrite();
        $this->on($this->request->is('do=continue'))->continueWrite();
        $this->on($this->request->is('do=optimize'))->optimize();
        $this->on($this->request->is('do=translate'))->translate();
    }
    
    /**
     * Action 入口（兼容旧版本）
     *
     * @access public
     * @return void
     */
    public function action()
    {
        $this->execute();
    }

    /**
     * 生成文章总结
     *
     * @access public
     * @return void
     */
    public function summary()
    {
        $content = $this->request->get('content', '');
        
        if (empty($content)) {
            $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
        }

        $prompt = "请用简洁的语言总结以下内容的核心要点，控制在 150 字以内：\n\n" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 改写内容
     *
     * @access public
     * @return void
     */
    public function rewrite()
    {
        $content = $this->request->get('content', '');
        
        if (empty($content)) {
            $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
        }

        $prompt = "请改写以下内容，保持原意但使用不同的表达方式，使其更加流畅和专业：\n\n" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 续写内容
     *
     * @access public
     * @return void
     */
    public function continueWrite()
    {
        $content = $this->request->get('content', '');
        
        if (empty($content)) {
            $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
        }

        $prompt = "请根据以下内容继续写作，保持风格一致，续写 200-300 字：\n\n" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 优化内容
     *
     * @access public
     * @return void
     */
    public function optimize()
    {
        $content = $this->request->get('content', '');
        
        if (empty($content)) {
            $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
        }

        $prompt = "请优化以下内容，改进语言表达、修正语法错误、提升可读性：\n\n" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 翻译内容
     *
     * @access public
     * @return void
     */
    public function translate()
    {
        $content = $this->request->get('content', '');
        $targetLang = $this->request->get('lang', 'en');
        
        if (empty($content)) {
            $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
        }

        $langMap = [
            'en' => '英文',
            'zh' => '中文',
            'ja' => '日文',
            'ko' => '韩文',
            'fr' => '法文',
            'de' => '德文',
            'es' => '西班牙文'
        ];

        $langName = $langMap[$targetLang] ?? '英文';
        $prompt = "请将以下内容翻译成{$langName}：\n\n" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 获取文章总结（前台使用）
     *
     * @access public
     * @return void
     */
    public function getSummary()
    {
        $cid = $this->request->get('cid', 0);
        
        if (empty($cid)) {
            $this->response->throwJson(['success' => false, 'message' => '文章 ID 不能为空']);
        }

        // 获取文章内容
        $db = \Typecho\Db::get();
        $post = $db->fetchRow($db->select()->from('table.contents')
            ->where('cid = ?', $cid)
            ->where('type = ?', 'post')
            ->limit(1));

        if (!$post) {
            $this->response->throwJson(['success' => false, 'message' => '文章不存在']);
        }

        // 获取插件配置
        $options = Options::alloc();
        $plugin = $options->plugin('TypechoAI');
        $summaryPrompt = $plugin->summaryPrompt ?? '请用简洁的语言总结以下文章的核心内容，控制在 200 字以内：';

        // 清理 HTML 标签
        $content = strip_tags($post['text']);
        $content = mb_substr($content, 0, 3000, 'UTF-8'); // 限制长度

        $prompt = $summaryPrompt . "\n\n标题：" . $post['title'] . "\n\n内容：" . $content;
        $result = $this->callAI($prompt);
        
        $this->response->throwJson($result);
    }

    /**
     * 测试 API 配置
     *
     * @access public
     * @return void
     */
    public function testAPI()
    {
        // 从请求中获取配置参数（用于测试未保存的配置）
        $apiUrl = $this->request->get('apiUrl');
        $apiKey = $this->request->get('apiKey');
        $model = $this->request->get('model');
        $temperature = floatval($this->request->get('temperature', 0.7));
        $maxTokens = intval($this->request->get('maxTokens', 2000));
        $timeout = intval($this->request->get('timeout', 30));
        
        // 如果没有传参数，则使用已保存的配置
        if (!$apiUrl || !$apiKey || !$model) {
            $options = Options::alloc();
            $plugin = $options->plugin('TypechoAI');
            
            if (!$plugin) {
                $this->response->throwJson(['success' => false, 'message' => '插件未配置']);
                return;
            }
            
            $apiUrl = $plugin->apiUrl;
            $apiKey = $plugin->apiKey;
            $model = $plugin->model;
            $temperature = floatval($plugin->temperature ?? 0.7);
            $maxTokens = intval($plugin->maxTokens ?? 2000);
            $timeout = intval($plugin->timeout ?? 30);
        }
        
        $prompt = "你好，这是一个测试消息，请简单回复'测试成功'即可。";
        $result = $this->callAIWithConfig($prompt, $apiUrl, $apiKey, $model, $temperature, $maxTokens, $timeout);
        
        if ($result['success']) {
            $result['message'] = 'API 配置测试成功！AI 返回: ' . mb_substr($result['content'], 0, 100);
        }
        
        $this->response->throwJson($result);
    }

    /**
     * 使用指定配置调用 AI API
     *
     * @access private
     * @param string $prompt 提示词
     * @param string $apiUrl API地址
     * @param string $apiKey API密钥
     * @param string $model 模型名称
     * @param float $temperature 温度参数
     * @param int $maxTokens 最大Token数
     * @param int $timeout 超时时间
     * @return array
     */
    private function callAIWithConfig($prompt, $apiUrl, $apiKey, $model, $temperature, $maxTokens, $timeout)
    {
        // 构建请求数据
        $data = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxTokens
        ];

        // 使用 cURL 发送请求
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);
        curl_close($ch);

        // cURL 错误
        if ($error) {
            return ['success' => false, 'message' => 'API 请求失败: ' . $error];
        }

        // HTTP 状态码错误
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($response) {
                if (stripos($contentType, 'text/html') !== false || stripos($response, '<!DOCTYPE') === 0) {
                    $errorMsg .= ' - 服务器返回了HTML页面而不是JSON（可能是认证失败或API地址错误）';
                    if (preg_match('/<title>(.*?)<\/title>/i', $response, $matches)) {
                        $errorMsg .= '，页面标题: ' . strip_tags($matches[1]);
                    }
                } else {
                    $errorData = json_decode($response, true);
                    if ($errorData && isset($errorData['error'])) {
                        if (is_array($errorData['error'])) {
                            $errorMsg .= ' - ' . ($errorData['error']['message'] ?? json_encode($errorData['error']));
                        } else {
                            $errorMsg .= ' - ' . $errorData['error'];
                        }
                    } else {
                        $errorMsg .= ' - ' . mb_substr($response, 0, 200);
                    }
                }
            }
            return ['success' => false, 'message' => 'API 返回错误: ' . $errorMsg];
        }

        // 检查响应是否为JSON
        if (stripos($contentType, 'application/json') === false && stripos($response, '{') !== 0) {
            return [
                'success' => false, 
                'message' => 'API 返回的不是JSON格式（Content-Type: ' . $contentType . '）。响应内容: ' . mb_substr($response, 0, 200)
            ];
        }

        // 解析JSON
        $result = json_decode($response, true);
        $jsonError = json_last_error();
        
        if ($jsonError !== JSON_ERROR_NONE) {
            return [
                'success' => false, 
                'message' => 'JSON 解析失败: ' . json_last_error_msg() . '。响应内容: ' . mb_substr($response, 0, 200)
            ];
        }

        // 检查返回数据格式
        if (!$result || !isset($result['choices'][0]['message']['content'])) {
            return [
                'success' => false, 
                'message' => 'API 返回数据格式错误。返回内容: ' . json_encode($result)
            ];
        }

        return [
            'success' => true,
            'content' => trim($result['choices'][0]['message']['content'])
        ];
    }
    
    /**
     * 调用 AI API
     *
     * @access private
     * @param string $prompt 提示词
     * @return array
     */
    private function callAI($prompt)
    {
        $options = Options::alloc();
        $plugin = $options->plugin('TypechoAI');

        if (!$plugin) {
            return ['success' => false, 'message' => '插件未配置'];
        }

        $apiUrl = $plugin->apiUrl;
        $apiKey = $plugin->apiKey;
        $model = $plugin->model;
        $temperature = floatval($plugin->temperature ?? 0.7);
        $maxTokens = intval($plugin->maxTokens ?? 2000);
        $timeout = intval($plugin->timeout ?? 30);

        // 构建请求数据
        $data = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxTokens
        ];

        // 使用 cURL 发送请求
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // 允许自签名证书
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);
        curl_close($ch);

        // cURL 错误
        if ($error) {
            return ['success' => false, 'message' => 'API 请求失败: ' . $error];
        }

        // HTTP 状态码错误
        if ($httpCode !== 200) {
            // 尝试解析错误响应
            $errorMsg = 'HTTP ' . $httpCode;
            if ($response) {
                // 如果返回的是HTML，截取前200字符
                if (stripos($contentType, 'text/html') !== false || stripos($response, '<!DOCTYPE') === 0) {
                    $errorMsg .= ' - 服务器返回了HTML页面而不是JSON（可能是认证失败或API地址错误）';
                    // 尝试提取页面标题
                    if (preg_match('/<title>(.*?)<\/title>/i', $response, $matches)) {
                        $errorMsg .= '，页面标题: ' . strip_tags($matches[1]);
                    }
                } else {
                    // 尝试解析JSON错误信息
                    $errorData = json_decode($response, true);
                    if ($errorData && isset($errorData['error'])) {
                        if (is_array($errorData['error'])) {
                            $errorMsg .= ' - ' . ($errorData['error']['message'] ?? json_encode($errorData['error']));
                        } else {
                            $errorMsg .= ' - ' . $errorData['error'];
                        }
                    } else {
                        $errorMsg .= ' - ' . mb_substr($response, 0, 200);
                    }
                }
            }
            return ['success' => false, 'message' => 'API 返回错误: ' . $errorMsg];
        }

        // 检查响应是否为JSON
        if (stripos($contentType, 'application/json') === false && stripos($response, '{') !== 0) {
            return [
                'success' => false, 
                'message' => 'API 返回的不是JSON格式（Content-Type: ' . $contentType . '）。响应内容: ' . mb_substr($response, 0, 200)
            ];
        }

        // 解析JSON
        $result = json_decode($response, true);
        $jsonError = json_last_error();
        
        if ($jsonError !== JSON_ERROR_NONE) {
            return [
                'success' => false, 
                'message' => 'JSON 解析失败: ' . json_last_error_msg() . '。响应内容: ' . mb_substr($response, 0, 200)
            ];
        }

        // 检查返回数据格式
        if (!$result || !isset($result['choices'][0]['message']['content'])) {
            return [
                'success' => false, 
                'message' => 'API 返回数据格式错误。返回内容: ' . json_encode($result)
            ];
        }

        return [
            'success' => true,
            'content' => trim($result['choices'][0]['message']['content'])
        ];
    }
}

