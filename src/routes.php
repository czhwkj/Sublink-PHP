<?php
/**
 * Application Routes
 */

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Sublink\Services\ParserService;
use Sublink\Services\ShortLinkService;
use Sublink\Builders\ClashBuilder;
use Sublink\Storage\RedisAdapter;
use Sublink\View\Template;
use Symfony\Component\Yaml\Yaml;

return function (App $app) {
    // Load configuration
    $config = require __DIR__ . '/Config/app.php';
    $rulesConfig = require __DIR__ . '/Config/rules.php';

    // Initialize services
    $parserService = new ParserService($config['parser'] ?? []);

    // Initialize storage if Redis is available
    $storage = null;
    try {
        $storage = new RedisAdapter($config['storage']['redis'] ?? []);
    } catch (\Exception $e) {
        // Redis not available, will use memory storage
    }

    $shortLinkService = $storage ? new ShortLinkService($storage, $config['short_link'] ?? []) : null;

    // Initialize template engine
    $template = new Template(__DIR__ . '/View');

    // Home page - Display form
    $app->get('/', function (Request $request, Response $response) use ($template) {
        $html = $template->render('home');
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    });

    // Home page - Handle form submission
    $app->post('/', function (Request $request, Response $response) use (
        $template,
        $parserService,
        $shortLinkService,
        $rulesConfig
    ) {
        $data = $request->getParsedBody();
        $error = null;
        $success = null;
        $result = null;
        $formData = [
            'subscription' => $data['subscription'] ?? '',
            'client' => $data['client'] ?? 'clash',
            'rules' => $data['rules'] ?? ['balanced']
        ];

        // Verify CSRF token
        $csrfToken = $data['csrf_token'] ?? '';
        if (!Template::verifyCsrfToken($csrfToken)) {
            $error = '无效的请求令牌,请刷新页面重试';
        } else {
            $action = $data['action'] ?? '';
            $subscription = trim($data['subscription'] ?? '');
            $client = $data['client'] ?? 'clash';
            $rules = $data['rules'] ?? ['balanced'];

            if (empty($subscription)) {
                $error = '请输入订阅链接或配置内容';
            } else {
                try {
                    if ($action === 'generate') {
                        // Generate configuration
                        $nodes = $parserService->parse($subscription);

                        // Merge rules
                        $mergedRules = [];
                        foreach ($rules as $ruleName) {
                            if (isset($rulesConfig[$ruleName])) {
                                $mergedRules = array_merge($mergedRules, $rulesConfig[$ruleName]);
                            }
                        }

                        if ($client === 'clash') {
                            $builder = new ClashBuilder();
                            $config = $builder->build($nodes, $mergedRules);
                            $result = Yaml::dump($config, 10, 2);
                        } elseif ($client === 'singbox') {
                            // Build Sing-box config
                            $singboxConfig = [
                                'log' => ['level' => 'info'],
                                'dns' => [
                                    'servers' => [
                                        ['tag' => 'dns_proxy', 'type' => 'udp', 'server' => '8.8.8.8'],
                                        ['tag' => 'dns_direct', 'type' => 'udp', 'server' => '223.5.5.5']
                                    ],
                                    'rules' => [],
                                    'final' => 'dns_direct'
                                ],
                                'inbounds' => [
                                    ['type' => 'tun', 'tag' => 'tun-in', 'auto_route' => true]
                                ],
                                'outbounds' => [],
                                'route' => ['rules' => [], 'final' => 'PROXY']
                            ];

                            foreach ($nodes as $node) {
                                $outbound = [
                                    'type' => $node->type,
                                    'tag' => $node->tag,
                                    'server' => $node->server,
                                    'server_port' => $node->server_port
                                ];

                                if ($node->uuid) $outbound['uuid'] = $node->uuid;
                                if ($node->password) $outbound['password'] = $node->password;
                                if ($node->method) $outbound['method'] = $node->method;

                                $singboxConfig['outbounds'][] = $outbound;
                            }

                            $proxyTags = array_column($singboxConfig['outbounds'], 'tag');
                            array_unshift($singboxConfig['outbounds'], [
                                'type' => 'selector',
                                'tag' => 'PROXY',
                                'outbounds' => $proxyTags
                            ]);

                            $result = json_encode($singboxConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                        } else {
                            $result = json_encode($nodes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                        }

                        $success = '配置生成成功!';
                    } elseif ($action === 'shorten') {
                        // Create short link
                        if (!$shortLinkService) {
                            $error = '短链接服务不可用,请检查Redis配置';
                        } else {
                            $code = $shortLinkService->create($subscription);
                            $baseUrl = (string)$request->getUri()->withPath('')->withQuery('');
                            $shortUrl = $baseUrl . '/c/' . $code;
                            $result = "短链接: {$shortUrl}\n短码: {$code}\n原始URL: {$subscription}";
                            $success = '短链接创建成功!';
                        }
                    }
                } catch (\Exception $e) {
                    $error = '错误: ' . $e->getMessage();
                }
            }
        }

        $html = $template->render('home', [
            'error' => $error,
            'success' => $success,
            'result' => $result,
            'formData' => $formData
        ]);
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    });

    // Health check
    $app->get('/health', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'status' => 'ok',
            'timestamp' => time(),
            'version' => '1.0.0'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // Clash configuration endpoint
    $app->get('/clash', function (Request $request, Response $response) use ($parserService, $rulesConfig) {
        try {
            $params = $request->getQueryParams();
            $configInput = $params['config'] ?? '';
            $selectedRules = json_decode($params['selectedRules'] ?? '[]', true);
            $customRules = json_decode($params['customRules'] ?? '[]', true);

            if (empty($configInput)) {
                throw new \InvalidArgumentException('Missing config parameter');
            }

            // Parse subscription
            $nodes = $parserService->parse($configInput);

            // Merge rules
            $rules = [];
            foreach ($selectedRules as $ruleName) {
                if (isset($rulesConfig[$ruleName])) {
                    $rules = array_merge($rules, $rulesConfig[$ruleName]);
                }
            }
            $rules = array_merge($rules, $customRules);

            // Build Clash config
            $builder = new ClashBuilder();
            $clashConfig = $builder->build($nodes, $rules);

            // Output YAML
            $yaml = Yaml::dump($clashConfig, 10, 2);
            $response->getBody()->write($yaml);

            return $response
                ->withHeader('Content-Type', 'text/yaml; charset=utf-8')
                ->withHeader('Content-Disposition', 'attachment; filename="clash_config.yaml"');

        } catch (\Exception $e) {
            $error = [
                'success' => false,
                'error' => [
                    'code' => 'PARSE_ERROR',
                    'message' => $e->getMessage()
                ]
            ];
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    });

    // Sing-box configuration endpoint
    $app->get('/singbox', function (Request $request, Response $response) use ($parserService) {
        try {
            $params = $request->getQueryParams();
            $configInput = $params['config'] ?? '';

            if (empty($configInput)) {
                throw new \InvalidArgumentException('Missing config parameter');
            }

            // Parse subscription
            $nodes = $parserService->parse($configInput);

            // Build basic Sing-box config
            $singboxConfig = [
                'log' => ['level' => 'info'],
                'dns' => [
                    'servers' => [
                        ['tag' => 'dns_proxy', 'type' => 'udp', 'server' => '8.8.8.8'],
                        ['tag' => 'dns_direct', 'type' => 'udp', 'server' => '223.5.5.5']
                    ],
                    'rules' => [],
                    'final' => 'dns_direct'
                ],
                'inbounds' => [
                    ['type' => 'tun', 'tag' => 'tun-in', 'auto_route' => true]
                ],
                'outbounds' => [],
                'route' => ['rules' => [], 'final' => 'PROXY']
            ];

            // Add nodes as outbounds
            foreach ($nodes as $node) {
                $outbound = [
                    'type' => $node->type,
                    'tag' => $node->tag,
                    'server' => $node->server,
                    'server_port' => $node->server_port
                ];

                if ($node->uuid) $outbound['uuid'] = $node->uuid;
                if ($node->password) $outbound['password'] = $node->password;
                if ($node->method) $outbound['method'] = $node->method;

                $singboxConfig['outbounds'][] = $outbound;
            }

            // Add selector
            $proxyTags = array_column($singboxConfig['outbounds'], 'tag');
            array_unshift($singboxConfig['outbounds'], [
                'type' => 'selector',
                'tag' => 'PROXY',
                'outbounds' => $proxyTags
            ]);

            $response->getBody()->write(json_encode($singboxConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $error = [
                'success' => false,
                'error' => [
                    'code' => 'PARSE_ERROR',
                    'message' => $e->getMessage()
                ]
            ];
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    });

    // Short link creation endpoint
    $app->get('/shorten-v2', function (Request $request, Response $response) use ($shortLinkService) {
        if (!$shortLinkService) {
            $error = ['success' => false, 'error' => ['code' => 'SERVICE_UNAVAILABLE', 'message' => 'Short link service not available']];
            $response->getBody()->write(json_encode($error));
            return $response->withStatus(503)->withHeader('Content-Type', 'application/json');
        }

        try {
            $params = $request->getQueryParams();
            $url = $params['url'] ?? '';
            $shortCode = $params['shortCode'] ?? null;
            $ttl = isset($params['ttl']) ? (int)$params['ttl'] : null;

            $code = $shortLinkService->create($url, $shortCode, $ttl);

            $baseUrl = (string)$request->getUri()->withPath('')->withQuery('');
            $result = [
                'success' => true,
                'data' => [
                    'short_url' => $baseUrl . '/c/' . $code,
                    'short_code' => $code,
                    'original_url' => $url
                ]
            ];

            $response->getBody()->write(json_encode($result, JSON_PRETTY_PRINT));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $error = [
                'success' => false,
                'error' => [
                    'code' => 'SHORT_LINK_ERROR',
                    'message' => $e->getMessage()
                ]
            ];
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    });

    // Short link redirect endpoints
    $redirectHandler = function (Request $request, Response $response, array $args, string $prefix) use ($shortLinkService) {
        if (!$shortLinkService) {
            return $response->withStatus(503);
        }

        $code = $args['code'];
        $originalUrl = $shortLinkService->resolve($code);

        if ($originalUrl === null) {
            $response->getBody()->write('Short link not found');
            return $response->withStatus(404);
        }

        // Reconstruct full URL with config parameter
        $baseUrl = (string)$request->getUri()->withPath('')->withQuery('');
        $fullUrl = $baseUrl . '/' . $prefix . '?config=' . urlencode($originalUrl);

        return $response
            ->withStatus(302)
            ->withHeader('Location', $fullUrl);
    };

    $app->get('/s/{code}', function (Request $request, Response $response, $args) use ($redirectHandler) {
        return $redirectHandler($request, $response, $args, 'surge');
    });

    $app->get('/b/{code}', function (Request $request, Response $response, $args) use ($redirectHandler) {
        return $redirectHandler($request, $response, $args, 'singbox');
    });

    $app->get('/c/{code}', function (Request $request, Response $response, $args) use ($redirectHandler) {
        return $redirectHandler($request, $response, $args, 'clash');
    });

    $app->get('/x/{code}', function (Request $request, Response $response, $args) use ($redirectHandler) {
        return $redirectHandler($request, $response, $args, 'xray');
    });
};
