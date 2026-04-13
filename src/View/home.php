<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sublink PHP - 多协议代理订阅转换</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-50: #eff6ff;
            --primary-100: #dbeafe;
            --primary-200: #bfdbfe;
            --primary-300: #93c5fd;
            --primary-400: #60a5fa;
            --primary-500: #3b82f6;
            --primary-600: #2563eb;
            --primary-700: #1d4ed8;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--gray-50);
            color: var(--gray-900);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Navigation */
        .nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 64px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--gray-200);
            z-index: 1000;
        }

        .nav-container {
            max-width: 896px;
            margin: 0 auto;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 600;
            color: var(--gray-900);
            text-decoration: none;
        }

        .nav-brand i {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
            color: white;
            border-radius: 8px;
            font-size: 16px;
        }

        .nav-links {
            display: flex;
            gap: 8px;
        }

        .nav-link {
            padding: 8px 16px;
            border-radius: 9999px;
            font-size: 14px;
            font-weight: 500;
            color: var(--gray-600);
            text-decoration: none;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background: var(--gray-100);
            color: var(--gray-900);
        }

        /* Main Content */
        .main {
            padding-top: 96px;
            padding-bottom: 48px;
            min-height: 100vh;
        }

        .container {
            max-width: 896px;
            margin: 0 auto;
            padding: 0 16px;
        }

        /* Hero Section */
        .hero {
            text-align: center;
            margin-bottom: 48px;
        }

        .hero h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 16px;
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero p {
            font-size: 18px;
            color: var(--gray-600);
            max-width: 600px;
            margin: 0 auto;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-200);
            padding: 24px;
            margin-bottom: 24px;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .card-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-50);
            color: var(--primary-600);
            border-radius: 9999px;
            font-size: 18px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-900);
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 8px;
        }

        .form-input,
        .form-textarea,
        .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            font-size: 14px;
            color: var(--gray-900);
            background: white;
            transition: all 0.2s;
        }

        .form-input:focus,
        .form-textarea:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary-500);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
            font-family: 'Courier New', monospace;
        }

        .form-select {
            cursor: pointer;
        }

        /* Checkbox Group */
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
        }

        .checkbox-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px;
            border-radius: 12px;
            border: 2px solid var(--gray-200);
            cursor: pointer;
            transition: all 0.2s;
        }

        .checkbox-item:hover {
            background: var(--gray-50);
            border-color: var(--gray-300);
        }

        .checkbox-item.checked {
            border-color: var(--primary-500);
            background: var(--primary-50);
        }

        .checkbox-input {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: var(--primary-600);
        }

        .checkbox-content {
            flex: 1;
        }

        .checkbox-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 4px;
        }

        .checkbox-desc {
            font-size: 12px;
            color: var(--gray-500);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-600), var(--primary-500));
            color: white;
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -3px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-200);
        }

        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-group .btn {
            flex: 1;
        }

        /* Alert Messages */
        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert i {
            font-size: 20px;
        }

        /* Result Box */
        .result-box {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 16px;
            margin-top: 24px;
        }

        .result-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .result-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-700);
        }

        .result-content {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            padding: 16px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: var(--gray-800);
            max-height: 400px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .copy-btn {
            padding: 8px 16px;
            background: var(--primary-500);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .copy-btn:hover {
            background: var(--primary-600);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 32px 0;
            color: var(--gray-500);
            font-size: 14px;
        }

        .footer a {
            color: var(--primary-600);
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .hero h1 {
                font-size: 28px;
            }

            .hero p {
                font-size: 16px;
            }

            .btn-group {
                flex-direction: column;
            }

            .checkbox-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="nav">
        <div class="nav-container">
            <a href="/" class="nav-brand">
                <i class="fas fa-link"></i>
                <span>Sublink PHP</span>
            </a>
            <div class="nav-links">
                <a href="/" class="nav-link">首页</a>
                <a href="https://github.com/czhwkj/Sublink-PHP" class="nav-link" target="_blank">
                    <i class="fab fa-github"></i> GitHub
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <!-- Hero Section -->
            <div class="hero">
                <h1>多协议代理订阅转换</h1>
                <p>支持 VLESS、VMess、Shadowsocks、Trojan 等多种协议，一键转换为 Clash、Sing-box、Surge 等客户端配置</p>
            </div>

            <!-- Error Message -->
            <?php if (isset($error) && $error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo Sublink\View\Template::escape($error); ?></span>
            </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if (isset($success) && $success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo Sublink\View\Template::escape($success); ?></span>
            </div>
            <?php endif; ?>

            <!-- Main Form -->
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo Sublink\View\Template::csrfToken(); ?>">

                <!-- Subscription Input Card -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-link"></i>
                        </div>
                        <h2 class="card-title">订阅链接或配置内容</h2>
                    </div>
                    <div class="form-group">
                        <textarea 
                            class="form-textarea" 
                            name="subscription" 
                            placeholder="粘贴订阅链接或直接输入代理链接（支持 vless://、vmess://、ss://、trojan:// 等）"
                            rows="4"
                        ><?php echo isset($formData['subscription']) ? Sublink\View\Template::escape($formData['subscription']) : ''; ?></textarea>
                    </div>
                </div>

                <!-- Client Selection Card -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h2 class="card-title">目标客户端</h2>
                    </div>
                    <div class="form-group">
                        <select class="form-select" name="client">
                            <option value="clash" <?php echo (isset($formData['client']) && $formData['client'] === 'clash') ? 'selected' : ''; ?>>Clash</option>
                            <option value="singbox" <?php echo (isset($formData['client']) && $formData['client'] === 'singbox') ? 'selected' : ''; ?>>Sing-box</option>
                            <option value="surge" <?php echo (isset($formData['client']) && $formData['client'] === 'surge') ? 'selected' : ''; ?>>Surge</option>
                            <option value="xray" <?php echo (isset($formData['client']) && $formData['client'] === 'xray') ? 'selected' : ''; ?>>Xray</option>
                        </select>
                    </div>
                </div>

                <!-- Rules Selection Card -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h2 class="card-title">规则集选择</h2>
                    </div>
                    <div class="checkbox-grid">
                        <label class="checkbox-item <?php echo (isset($formData['rules']) && in_array('minimal', $formData['rules'])) ? 'checked' : ''; ?>">
                            <input type="checkbox" name="rules[]" value="minimal" class="checkbox-input" <?php echo (isset($formData['rules']) && in_array('minimal', $formData['rules'])) ? 'checked' : ''; ?>>
                            <div class="checkbox-content">
                                <div class="checkbox-title">Minimal</div>
                                <div class="checkbox-desc">最小化规则，仅核心规则，性能最优</div>
                            </div>
                        </label>
                        <label class="checkbox-item <?php echo (!isset($formData['rules']) || in_array('balanced', $formData['rules'] ?? [])) ? 'checked' : ''; ?>">
                            <input type="checkbox" name="rules[]" value="balanced" class="checkbox-input" <?php echo (!isset($formData['rules']) || in_array('balanced', $formData['rules'] ?? [])) ? 'checked' : ''; ?>>
                            <div class="checkbox-content">
                                <div class="checkbox-title">Balanced</div>
                                <div class="checkbox-desc">平衡规则，兼顾性能与功能，推荐使用</div>
                            </div>
                        </label>
                        <label class="checkbox-item <?php echo (isset($formData['rules']) && in_array('comprehensive', $formData['rules'])) ? 'checked' : ''; ?>">
                            <input type="checkbox" name="rules[]" value="comprehensive" class="checkbox-input" <?php echo (isset($formData['rules']) && in_array('comprehensive', $formData['rules'])) ? 'checked' : ''; ?>>
                            <div class="checkbox-content">
                                <div class="checkbox-title">Comprehensive</div>
                                <div class="checkbox-desc">全面规则，包含广告过滤和隐私保护</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="btn-group">
                    <button type="submit" name="action" value="generate" class="btn btn-primary">
                        <i class="fas fa-magic"></i>
                        生成配置
                    </button>
                    <button type="submit" name="action" value="shorten" class="btn btn-secondary">
                        <i class="fas fa-compress-alt"></i>
                        创建短链接
                    </button>
                </div>
            </form>

            <!-- Result Display -->
            <?php if (isset($result) && $result): ?>
            <div class="result-box">
                <div class="result-header">
                    <span class="result-title">生成结果</span>
                    <button class="copy-btn" onclick="copyResult()">
                        <i class="fas fa-copy"></i> 复制
                    </button>
                </div>
                <div class="result-content" id="resultContent"><?php echo Sublink\View\Template::escape($result); ?></div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>© 2024 Sublink PHP. Made with <i class="fas fa-heart" style="color: #ef4444;"></i> by <a href="https://github.com/czhwkj" target="_blank">CZHWKJ</a></p>
    </footer>

    <script>
        // Checkbox toggle effect
        document.querySelectorAll('.checkbox-item').forEach(item => {
            const checkbox = item.querySelector('.checkbox-input');
            checkbox.addEventListener('change', () => {
                item.classList.toggle('checked', checkbox.checked);
            });
        });

        // Copy result to clipboard
        function copyResult() {
            const content = document.getElementById('resultContent').innerText;
            navigator.clipboard.writeText(content).then(() => {
                const btn = document.querySelector('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> 已复制';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                }, 2000);
            });
        }
    </script>
</body>
</html>
