# Sublink PHP

一个支持多协议代理订阅聚合、转换、规则管理与分发的轻量级PHP服务平台。

## 功能特性

### 核心功能

1. **多协议订阅转换**
   - 支持 vmess、vless、shadowsocks、trojan、hysteria2、tuic 等协议
   - 支持 Clash / Sing-box / Surge / Xray 配置导入
   - 自动识别并转换为目标客户端格式

2. **多订阅聚合**
   - 支持多个订阅源合并
   - 自动去重与分组
   - 支持按国家或标签分类

3. **规则引擎**
   - 内置规则模板（广告 / AI / 流媒体等）
   - 支持自定义规则（JSON）
   - 支持规则优先级控制

4. **配置模板系统**
   - 支持用户上传基础配置模板
   - 自动在生成配置时套用
   - 支持多客户端模板

5. **API接口**
   - 提供统一 REST API
   - 支持自动化订阅生成
   - 支持批量处理

6. **短链接系统**
   - 支持订阅链接短链化
   - 支持自定义短码
   - 支持过期策略

7. **存储与持久化**
   - 支持 Redis / KV 存储
   - 支持配置与短链持久化
   - 支持 TTL 自动过期

## 技术栈

- **PHP**: 8.0+
- **Web框架**: Slim 4.x
- **YAML解析**: Symfony YAML
- **Redis客户端**: Predis
- **HTTP客户端**: Guzzle
- **日志**: Monolog
- **测试**: PHPUnit

## 安装

### 环境要求

- PHP >= 8.0
- Composer
- Redis (可选，用于短链接和模板存储)

### 安装步骤

1. 克隆项目
```bash
git clone https://github.com/czhwkj/Sublink-PHP.git
cd sublink-php
```

2. 安装依赖
```bash
composer install
```

3. 配置环境变量
```bash
cp .env.example .env
# 编辑 .env 文件配置Redis等参数
```

4. 启动服务
```bash
php -S localhost:8080 -t public
```

## 使用

### API接口

#### 生成Clash配置
```
GET /clash?config=订阅URL&selectedRules=["AdBlock","Streaming"]
```

#### 生成Sing-box配置
```
GET /singbox?config=订阅URL&selectedRules=["AdBlock"]
```

#### 创建短链接
```
GET /shorten-v2?url=长URL&shortCode=自定义短码
```

## 开发

### 运行测试
```bash
composer test
```

### 代码规范
```bash
composer cs-check
composer cs-fix
```

## 部署

### Docker部署
```bash
docker-compose up -d
```

### 传统部署
- Nginx + PHP-FPM
- 配置虚拟主机指向 `public/` 目录

## 许可证

MIT License

## 贡献

欢迎提交 Issue 和 Pull Request！
