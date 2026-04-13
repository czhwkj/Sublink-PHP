<?php

namespace Sublink\View;

/**
 * 简单的PHP模板渲染类
 */
class Template
{
    private string $viewsPath;
    private array $globalData = [];

    public function __construct(string $viewsPath)
    {
        $this->viewsPath = rtrim($viewsPath, '/\\');
    }

    /**
     * 设置全局数据
     */
    public function setGlobalData(array $data): void
    {
        $this->globalData = $data;
    }

    /**
     * 渲染模板
     */
    public function render(string $template, array $data = []): string
    {
        $templateFile = $this->viewsPath . DIRECTORY_SEPARATOR . $template . '.php';
        
        if (!file_exists($templateFile)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        // 合并全局数据和局部数据
        $data = array_merge($this->globalData, $data);
        
        // 提取变量到当前作用域
        extract($data);
        
        // 开启输出缓冲
        ob_start();
        
        try {
            include $templateFile;
            return ob_get_clean();
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
    }

    /**
     * 转义HTML
     */
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * 生成CSRF Token
     */
    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * 验证CSRF Token
     */
    public static function verifyCsrfToken(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
