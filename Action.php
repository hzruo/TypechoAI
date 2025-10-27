<?php
namespace TypechoPlugin\TypechoAI;

use Typecho\Widget;
use Widget\Options;
use Widget\Base\Contents;
use Exception;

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
        // 设置错误处理，将所有错误转为异常
        set_error_handler(function($errno, $errstr, $errfile, $errline) {
            throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
        });
        
        try {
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
            $this->on($this->request->is('do=generateSummary'))->generateSummary();
            $this->on($this->request->is('do=generateTags'))->generateTags();
            $this->on($this->request->is('do=rewrite'))->rewrite();
            $this->on($this->request->is('do=continue'))->continueWrite();
            $this->on($this->request->is('do=optimize'))->optimize();
            $this->on($this->request->is('do=translate'))->translate();
            $this->on($this->request->is('do=getSummary'))->getSummary();
            $this->on($this->request->is('do=testAPI'))->testAPI();
            
        } catch (\Throwable $e) {
            // 捕获所有错误和异常，返回详细信息
            restore_error_handler();
            $this->response->throwJson([
                'success' => false,
                'message' => '执行出错: ' . $e->getMessage(),
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]
            ]);
        }
        
        restore_error_handler();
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
     * 生成文章总结并保存到摘要字段（编辑器使用）
     *
     * @access public
     * @return void
     */
    public function generateSummary()
    {
        try {
            $cid = $this->request->get('cid', 0);
            $content = $this->request->get('content', '');
            $title = $this->request->get('title', '');
            
            if (empty($content)) {
                $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
                return;
            }

            // 获取插件配置
            $options = Options::alloc();
            $plugin = $options->plugin('TypechoAI');
            
            if (!$plugin) {
                $this->response->throwJson(['success' => false, 'message' => 'TypechoAI 插件未正确配置']);
                return;
            }
            
            $summaryPrompt = $plugin->summaryPrompt ?? '请用简洁的语言总结以下文章的核心内容，控制在 200 字以内：';

            // 清理 HTML 标签并限制长度
            $cleanContent = strip_tags($content);
            $cleanContent = mb_substr($cleanContent, 0, 3000, 'UTF-8');

            $prompt = $summaryPrompt . "\n\n标题：" . $title . "\n\n内容：" . $cleanContent;
            $result = $this->callAI($prompt);
            
            // 如果生成成功且有文章ID，保存到现有的summaryContent字段
            if ($result['success'] && !empty($cid)) {
                try {
                    $db = \Typecho\Db::get();
                    
                    // 使用现有的summaryContent字段，直接保存纯内容
                    $fieldName = 'summaryContent';
                    
                    // 检查是否已有该字段
                    $existingField = $db->fetchRow($db->select()->from('table.fields')
                        ->where('cid = ?', $cid)
                        ->where('name = ?', $fieldName)
                        ->limit(1));
                    
                    if ($existingField) {
                        // 更新现有字段
                        $updateResult = $db->query($db->update('table.fields')
                            ->rows(['str_value' => $result['content']])
                            ->where('cid = ?', $cid)
                            ->where('name = ?', $fieldName));
                    } else {
                        // 插入新字段
                        $updateResult = $db->query($db->insert('table.fields')
                            ->rows([
                                'cid' => $cid,
                                'name' => $fieldName,
                                'type' => 'str',
                                'str_value' => $result['content']
                            ]));
                    }
                    
                    
                } catch (Exception $e) {
                    // 静默处理保存错误
                }
            }
            
            $this->response->throwJson($result);
            
        } catch (Exception $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => '生成总结时发生错误: ' . $e->getMessage()
            ]);
        } catch (\Error $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => 'PHP 错误: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 生成文章标签
     *
     * @access public
     * @return void
     */
    public function generateTags()
    {
        try {
            $content = $this->request->get('content', '');
            $title = $this->request->get('title', '');
            
            if (empty($content)) {
                $this->response->throwJson(['success' => false, 'message' => '内容不能为空']);
                return;
            }

            // 获取插件配置
            $options = Options::alloc();
            $plugin = $options->plugin('TypechoAI');
            
            if (!$plugin) {
                $this->response->throwJson(['success' => false, 'message' => 'TypechoAI 插件未正确配置']);
                return;
            }
            
            // 清理 HTML 标签并限制长度
            $cleanContent = strip_tags($content);
            $cleanContent = mb_substr($cleanContent, 0, 3000, 'UTF-8');

            // 获取数据库中已有的标签
            $existingTags = [];
            try {
                $db = \Typecho\Db::get();
                $tags = $db->fetchAll($db->select('name', 'count')
                    ->from('table.metas')
                    ->where('type = ?', 'tag')
                    ->order('count', \Typecho\Db::SORT_DESC)
                    ->limit(20));
                
                if ($tags) {
                    foreach ($tags as $tag) {
                        $existingTags[] = $tag['name'];
                    }
                }
            } catch (Exception $e) {
                // 查询失败时继续执行
                $existingTags = [];
            }

            $prompt = "请为以下文章生成2-3个相关标签，标签应该准确反映文章的主题和关键词。要求：\n";
            $prompt .= "1. 每个标签2-6个字\n";
            $prompt .= "2. 标签之间用英文逗号分隔\n";
            $prompt .= "3. 不要使用引号、括号或其他符号\n";
            $prompt .= "4. 标签要具体且有意义\n";
            $prompt .= "5. 直接输出标签，不要添加任何说明文字\n";
            
            if (!empty($existingTags)) {
                $prompt .= "6. 优先使用以下已有标签（如果相关）：" . implode('、', $existingTags) . "\n";
            }
            
            $prompt .= "\n示例格式：标签1,标签2,标签3\n\n";
            $prompt .= "标题：" . $title . "\n\n内容：" . $cleanContent;
            
            $result = $this->callAI($prompt);
            
            // 后处理：清理AI返回的标签内容
            if ($result['success'] && !empty($result['content'])) {
                $tags = $result['content'];
                
                // 移除可能的前缀文字
                $tags = preg_replace('/^(标签[:：]?|tags[:：]?|关键词[:：]?)/i', '', $tags);
                
                // 移除换行符和多余空格
                $tags = preg_replace('/\s+/', ' ', $tags);
                $tags = trim($tags);
                
                // 确保使用英文逗号分隔
                $tags = str_replace('，', ',', $tags);
                
                // 移除可能的引号
                $tags = str_replace(['"', "'"], '', $tags);
                
                $result['content'] = $tags;
            }
            
            $this->response->throwJson($result);
            
        } catch (Exception $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => '生成标签时发生错误: ' . $e->getMessage()
            ]);
        } catch (\Error $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => 'PHP 错误: ' . $e->getMessage()
            ]);
        }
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

        $prompt = "请改写以下内容，保持原意但使用不同的表达方式，使其更加流畅和专业。

【重要要求】
- 必须保留所有图片链接和URL地址，不能丢失任何链接
- 必须保留所有代码块的内容
- 可以调整文章结构和段落顺序，但不要删除图片和链接

【原文】
" . $content;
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

        $prompt = "请优化以下内容，改进语言表达、修正语法错误、提升可读性。

【重要要求】
- 必须保留所有图片链接和URL地址，不能丢失任何链接
- 必须保留所有代码块的内容
- 可以调整文章结构和段落顺序，但不要删除图片和链接

【原文】
" . $content;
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
            'es' => '西班牙文',
            'ru' => '俄文',
            'ar' => '阿拉伯文'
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
        try {
            $cid = $this->request->get('cid', 0);
            
            if (empty($cid)) {
                $this->response->throwJson(['success' => false, 'message' => '文章 ID 不能为空']);
                return;
            }

            // 获取文章内容
            $db = \Typecho\Db::get();
            $post = $db->fetchRow($db->select('cid', 'title', 'text', 'status')->from('table.contents')
                ->where('cid = ?', $cid)
                ->where('type = ?', 'post')
                ->limit(1));

            if (!$post) {
                $this->response->throwJson(['success' => false, 'message' => '文章不存在']);
                return;
            }
            
            // 检查现有的summaryContent字段
            $summaryContentField = $db->fetchRow($db->select('str_value')->from('table.fields')
                ->where('cid = ?', $cid)
                ->where('name = ?', 'summaryContent')
                ->limit(1));
            
            // 如果已有摘要内容，直接返回
            if ($summaryContentField && !empty($summaryContentField['str_value'])) {
                $this->response->throwJson([
                    'success' => true, 
                    'content' => trim($summaryContentField['str_value']),
                    'isNewGenerated' => false
                ]);
                return;
            }

            // 如果没有AI总结，则自动生成新的
            $options = Options::alloc();
            $plugin = $options->plugin('TypechoAI');
            
            if (!$plugin) {
                $this->response->throwJson(['success' => false, 'message' => 'TypechoAI 插件未正确配置']);
                return;
            }
            
            $summaryPrompt = $plugin->summaryPrompt ?? '请用简洁的语言总结以下文章的核心内容，控制在 200 字以内：';

            // 清理 HTML 标签
            $content = strip_tags($post['text']);
            $content = mb_substr($content, 0, 3000, 'UTF-8'); // 限制长度

            $prompt = $summaryPrompt . "\n\n标题：" . $post['title'] . "\n\n内容：" . $content;
            $result = $this->callAI($prompt);
            
            // 如果生成成功，保存到summaryContent字段
            if ($result['success']) {
                try {
                    $fieldName = 'summaryContent';
                    
                    // 检查是否已有该字段
                    $existingField = $db->fetchRow($db->select()->from('table.fields')
                        ->where('cid = ?', $cid)
                        ->where('name = ?', $fieldName)
                        ->limit(1));
                    
                    if ($existingField) {
                        // 更新现有字段
                        $updateResult = $db->query($db->update('table.fields')
                            ->rows(['str_value' => $result['content']])
                            ->where('cid = ?', $cid)
                            ->where('name = ?', $fieldName));
                    } else {
                        // 插入新字段
                        $updateResult = $db->query($db->insert('table.fields')
                            ->rows([
                                'cid' => $cid,
                                'name' => $fieldName,
                                'type' => 'str',
                                'str_value' => $result['content']
                            ]));
                    }
                    
                    
                    // 标记这是新生成的总结
                    $result['isNewGenerated'] = true;
                } catch (Exception $e) {
                    $result['isNewGenerated'] = true;
                }
            }
            
            $this->response->throwJson($result);
            
        } catch (Exception $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => '获取总结时发生错误: ' . $e->getMessage()
            ]);
        } catch (\Error $e) {
            $this->response->throwJson([
                'success' => false, 
                'message' => 'PHP 错误: ' . $e->getMessage()
            ]);
        }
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
        
        // 确保返回包含message字段
        if ($result['success'] && !isset($result['message'])) {
            $result['message'] = 'API 连接测试成功！AI 回复: ' . mb_substr($result['content'], 0, 50);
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
    
    /**
     * 流式调用 AI API（用于编辑器功能）
     *
     * @access private
     * @param string $prompt 提示词
     * @return void
     */
    private function callAIStream($prompt)
    {
        // 获取插件配置
        $options = Options::alloc();
        $plugin = $options->plugin('TypechoAI');
        
        if (!$plugin) {
            echo "data: " . json_encode(['error' => '插件未配置']) . "\n\n";
            flush();
            return;
        }
        
        $apiUrl = $plugin->apiUrl;
        $apiKey = $plugin->apiKey;
        $model = $plugin->model;
        $temperature = floatval($plugin->temperature ?? 0.7);
        $maxTokens = intval($plugin->maxTokens ?? 2000);
        $timeout = intval($plugin->timeout ?? 30);
        
        // 构建请求数据（启用流式输出）
        $data = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'stream' => true
        ];

        // 设置响应头为SSE
        @header('Content-Type: text/event-stream');
        @header('Cache-Control: no-cache');
        @header('Connection: keep-alive');
        @header('X-Accel-Buffering: no');
        
        // 禁用所有输出缓冲
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // 禁用PHP输出缓冲
        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', 0);
        @apache_setenv('no-gzip', 1);
        
        // 发送开始标记
        echo "data: " . json_encode(['start' => true]) . "\n\n";
        if (ob_get_level()) ob_flush();
        flush();
        
        // 使用 cURL 发送流式请求
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        
        // 设置写入回调函数，实时输出数据
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $data) {
            static $buffer = '';
            $buffer .= $data;
            
            // 按行处理SSE数据
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                
                // 跳过空行和注释
                if (empty(trim($line)) || strpos($line, ':') === 0) {
                    continue;
                }
                
                // 解析SSE数据
                if (strpos($line, 'data: ') === 0) {
                    $json = substr($line, 6);
                    
                    // 检查是否是结束标记
                    if (trim($json) === '[DONE]') {
                        echo "data: [DONE]\n\n";
                        flush();
                        continue;
                    }
                    
                    // 解析JSON
                    $chunk = json_decode($json, true);
                    if ($chunk && isset($chunk['choices'][0]['delta']['content'])) {
                        $content = $chunk['choices'][0]['delta']['content'];
                        // 转发给前端
                        echo "data: " . json_encode(['content' => $content]) . "\n\n";
                        if (ob_get_level()) ob_flush();
                        flush();
                    } elseif ($chunk && isset($chunk['error'])) {
                        // 处理错误
                        echo "data: " . json_encode(['error' => $chunk['error']['message'] ?? 'Unknown error']) . "\n\n";
                        if (ob_get_level()) ob_flush();
                        flush();
                    }
                }
            }
            
            return strlen($data);
        });
        
        curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            echo "data: " . json_encode(['error' => 'API 请求失败: ' . $error]) . "\n\n";
            if (ob_get_level()) ob_flush();
            flush();
        } else {
            // 发送结束标记
            echo "data: [DONE]\n\n";
            if (ob_get_level()) ob_flush();
            flush();
        }
    }
}

