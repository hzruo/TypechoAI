# Typecho AI 助手插件

一个强大的 Typecho AI 辅助插件，为你的博客编辑和阅读体验注入 AI 能力。

>安装方法：下载插件解压到`usr/plugins` 目录，注意：Github Release包默认会带上版本号，重命名文件夹为 **TypechoAI** 

## ✨ 功能特性

### 📝 编辑器 AI 辅助
在文章编辑页面提供以下 AI 功能：
- **总结**：快速总结选中内容的核心要点
- **改写**：用不同的表达方式重写内容，保持原意
- **续写**：根据上下文智能续写内容
- **优化**：改进语言表达、修正语法错误、提升可读性
- **翻译**：支持多语言翻译（中文、英文、日文、韩文等）

### 🎯 文章页面 AI 总结
- 在文章页面自动生成 AI 总结
- 可展开/收起，记住用户偏好
- 缓存机制，避免重复请求
- 简洁的卡片设计，与文章内容协调
- 支持主题自定义位置（见下方说明）

### 🔧 灵活配置
- 支持任何 OpenAI 兼容格式的 API
- 可配置 API 地址、密钥、模型名称
- 自定义温度参数、最大 Token 数
- 自定义总结提示词模板
- **一键测试 API 配置**：配置页面内置测试按钮，快速验证 API 是否可用

## 📦 支持的 LLM 服务

本插件支持所有兼容 OpenAI API 格式的服务，包括但不限于：

- **OpenAI**：GPT-4、GPT-3.5-turbo
- **Anthropic Claude**：通过中转服务
- **阿里云通义千问**：qwen-turbo、qwen-plus、qwen-max
- **百度文心一言**：ERNIE-Bot-turbo、ERNIE-Bot
- **智谱 ChatGLM**：glm-4、glm-3-turbo
- **DeepSeek**：deepseek-chat、deepseek-coder
- **Moonshot AI**：moonshot-v1-8k、moonshot-v1-32k
- **本地部署**：Ollama、LocalAI 等

## 📍 如何显示 AI 总结

AI 总结需要在主题模板中手动调用。请按照以下步骤操作：

### 步骤 1：找到主题的 post.php 文件

主题文件位置：`/usr/themes/你的主题名称/post.php`

例如：
- 默认主题：`/usr/themes/default/post.php`
- 自定义主题：`/usr/themes/mytheme/post.php`

### 步骤 2：编辑 post.php 文件

在 `post.php` 文件中找到文章内容输出的位置，通常是 `<?php $this->content(); ?>`

在这行代码**之前**添加以下代码：

```php
<?php if (class_exists('TypechoPlugin\TypechoAI\Plugin')): ?>
    <?php echo TypechoPlugin\TypechoAI\Plugin::renderSummary(); ?>
<?php endif; ?>
```

### 步骤 3：完整示例

假设你的 `post.php` 原本是这样的：

```php
<article class="post">
    <h1 class="post-title"><?php $this->title(); ?></h1>
    <div class="post-meta">
        <?php $this->date('Y-m-d'); ?>
    </div>
    <div class="post-content">
        <?php $this->content(); ?>
    </div>
</article>
```

修改后应该是这样：

```php
<article class="post">
    <h1 class="post-title"><?php $this->title(); ?></h1>
    <div class="post-meta">
        <?php $this->date('Y-m-d'); ?>
    </div>
    
    <!-- ========== 在这里添加 AI 总结 ========== -->
    <?php if (class_exists('TypechoPlugin\TypechoAI\Plugin')): ?>
        <?php echo TypechoPlugin\TypechoAI\Plugin::renderSummary(); ?>
    <?php endif; ?>
    <!-- ======================================== -->
    
    <div class="post-content">
        <?php $this->content(); ?>
    </div>
</article>
```

### 其他位置选项

你也可以将 AI 总结放在其他位置：

**1. 文章内容下方**
```php
<div class="post-content">
    <?php $this->content(); ?>
</div>

<!-- AI 总结放在内容后面 -->
<?php if (class_exists('TypechoPlugin\TypechoAI\Plugin')): ?>
    <?php echo TypechoPlugin\TypechoAI\Plugin::renderSummary(); ?>
<?php endif; ?>
```

**2. 侧边栏（如果有）**
在 `sidebar.php` 中添加：
```php
<?php if (class_exists('TypechoPlugin\TypechoAI\Plugin')): ?>
    <?php echo TypechoPlugin\TypechoAI\Plugin::renderSummary(); ?>
<?php endif; ?>
```

### 注意事项

- ✅ 确保在插件配置中启用了"文章总结功能"
- ✅ 修改主题文件前建议先备份
- ✅ 如果主题更新，需要重新添加这段代码
- ✅ 不同主题的文件结构可能不同，请根据实际情况调整位置

## 🚀 安装步骤

### 1. 下载插件
```bash
cd /path/to/typecho/usr/plugins
git clone https://github.com/yourusername/TypechoAI.git
```

或者直接下载 ZIP 包并解压到 `usr/plugins/TypechoAI` 目录。

### 2. 激活插件
1. 登录 Typecho 后台
2. 进入「控制台」→「插件」
3. 找到「Typecho AI 助手」插件
4. 点击「启用」按钮

### 3. 配置插件
1. 点击插件的「设置」按钮
2. 填写以下配置信息：

| 配置项 | 说明 | 示例 |
|--------|------|------|
| API 地址 | LLM API 的完整地址 | `https://api.openai.com/v1/chat/completions` |
| API Key | 你的 API 密钥 | `sk-xxx...` |
| 模型名称 | 使用的模型 | `gpt-3.5-turbo` |
| 温度参数 | 控制输出随机性（0-2） | `0.7` |
| 最大 Token 数 | 生成内容的最大长度 | `2000` |
| 文章总结功能 | 是否启用前台总结 | 启用/禁用 |
| 总结提示词 | 自定义总结提示词 | 可自定义 |
| 请求超时时间 | API 请求超时（秒） | `30` |

## 📖 使用指南

### 编辑器使用

1. **进入编辑页面**
   - 新建或编辑文章/页面时，会在编辑器上方看到 AI 工具栏（浅灰色背景）

2. **使用 AI 功能**
   - **选中文本**：选中需要处理的文本，点击对应按钮
   - **处理全文**：不选中任何文本，点击按钮会处理全部内容
   - **续写功能**：将光标放在需要续写的位置，点击「续写」按钮

3. **处理结果**
   - 如果选中了文本，AI 结果会直接替换选中部分
   - 如果未选中文本，会弹出对话框，可选择：
     - 插入到编辑器
     - 替换全部内容
     - 复制结果
     - 关闭对话框

### 文章总结使用

1. **添加到主题**
   - 按照上方「如何显示 AI 总结」的说明，在主题中添加调用代码
   - 建议放在文章标题下方、内容上方

2. **前台展示**
   - 访问单篇文章页面会看到 AI 总结卡片
   - 点击「展开」按钮查看总结内容
   - 首次展开时会自动生成总结

3. **缓存机制**
   - 总结内容会缓存在 sessionStorage 中
   - 刷新页面不会重复请求
   - 关闭浏览器后缓存失效

### 测试 API 配置

1. **无需保存即可测试**
   - 在插件配置页面填写 API 信息
   - 直接点击「测试 API 连接」按钮
   - 查看测试结果，确认配置正确后再保存

2. **测试结果说明**
   - ✅ 绿色提示：API 配置正确，可以正常使用
   - ❌ 红色提示：配置有误，根据错误信息调整配置

## 🎨 界面预览

### 编辑器工具栏
```
🤖 AI 助手
[📝 总结] [✏️ 改写] [➕ 续写] [✨ 优化] [🌐 翻译]
```
- 浅灰色背景，扁平化设计
- 与 Typecho 原生编辑器风格一致

### 文章总结卡片
```
┌─────────────────────────────────┐
│ 📝 AI 文章总结          [展开]  │
├─────────────────────────────────┤
│ 这里显示 AI 生成的文章总结内容   │
│ 简洁明了，帮助读者快速了解文章   │
└─────────────────────────────────┘
```
- 浅灰色背景 + 蓝色左边框
- 简洁卡片设计，与文章内容协调

### 配置页面测试按钮
```
[测试 API 连接] ✅ API 配置测试成功！
```
- 无需保存配置即可测试
- 实时显示测试结果

## ⚙️ 配置示例

### OpenAI 配置
```
API 地址: https://api.openai.com/v1/chat/completions
API Key: sk-proj-xxxxxxxxxxxxx
模型名称: gpt-4
温度参数: 0.7
最大 Token 数: 2000
```

### 通义千问配置
```
API 地址: https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions
API Key: sk-xxxxxxxxxxxxx
模型名称: qwen-turbo
温度参数: 0.7
最大 Token 数: 2000
```

### DeepSeek 配置
```
API 地址: https://api.deepseek.com/v1/chat/completions
API Key: sk-xxxxxxxxxxxxx
模型名称: deepseek-chat
温度参数: 0.7
最大 Token 数: 2000
```

### 本地 Ollama 配置
```
API 地址: http://localhost:11434/v1/chat/completions
API Key: ollama
模型名称: llama2
温度参数: 0.7
最大 Token 数: 2000
```

## 🔒 权限说明

- 编辑器 AI 功能：需要管理员权限
- 文章总结功能：所有访客可见（如果启用）

## 🐛 常见问题

### 1. AI 功能无响应
- 使用配置页面的「测试 API 连接」按钮检查配置
- 检查 API 地址和 API Key 是否正确
- 检查服务器是否能访问 API 地址
- 查看浏览器控制台是否有错误信息

### 2. 请求超时
- 增加「请求超时时间」配置
- 检查网络连接是否稳定
- 尝试使用更快的 API 服务
- 减少「最大 Token 数」配置

### 3. 文章总结不显示
- 确认已在主题模板中添加 `renderSummary()` 调用代码
- 确认「文章总结功能」已启用
- 查看浏览器控制台是否有 JavaScript 错误
- 检查是否在单篇文章页面（不是首页或列表页）

### 4. 编辑器工具栏不显示
- 清除浏览器缓存（Ctrl+F5 强制刷新）
- 检查是否有其他插件冲突
- 确认插件已正确激活
- 检查是否在文章/页面编辑页面

### 5. 测试按钮返回错误
- 查看详细的错误信息
- 常见错误：
  - `HTTP 401/403`：API Key 无效或过期
  - `HTTP 404`：API 地址错误
  - `服务器返回了HTML页面`：API 地址错误或认证失败
  - `JSON 解析失败`：API 返回格式不正确

## 🔧 开发说明

### 文件结构
```
TypechoAI/
├── Plugin.php          # 插件主文件
├── Action.php          # API 请求处理
├── README.md           # 说明文档
└── static/             # 静态资源
    ├── editor.js       # 编辑器 JS
    ├── editor.css      # 编辑器样式
    ├── summary.js      # 总结功能 JS
    └── summary.css     # 总结功能样式
```

### 钩子说明
- `admin/write-post.php->bottom`：文章编辑页面底部（编辑器工具栏）
- `admin/write-page.php->bottom`：页面编辑页面底部（编辑器工具栏）

### API 接口
- `/action/typecho-ai?do=summary`：总结内容（需要管理员权限）
- `/action/typecho-ai?do=rewrite`：改写内容（需要管理员权限）
- `/action/typecho-ai?do=continue`：续写内容（需要管理员权限）
- `/action/typecho-ai?do=optimize`：优化内容（需要管理员权限）
- `/action/typecho-ai?do=translate`：翻译内容（需要管理员权限）
- `/action/typecho-ai?do=getSummary`：获取文章总结（公开访问）
- `/action/typecho-ai?do=testAPI`：测试 API 配置（需要管理员权限）

### 主题调用方法
```php
// 渲染 AI 总结
TypechoPlugin\TypechoAI\Plugin::renderSummary($cid = null)
```
- `$cid`：文章 ID，可选参数，不传则自动获取当前文章 ID
- 返回：HTML 字符串，包含 AI 总结的完整代码


## 🤝 贡献

欢迎提交 Issue 和 Pull Request！

## 🙏 致谢

感谢所有为这个项目做出贡献的开发者！

## 📮 联系方式

- GitHub: https://github.com/hzruo/TypechoAI

---

如果这个插件对你有帮助，请给个 ⭐️ Star 支持一下！

