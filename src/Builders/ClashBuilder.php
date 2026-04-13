<?php

namespace Sublink\Builders;

use Sublink\Models\ProxyNode;

/**
 * Clash Configuration Builder
 *
 * Builds Clash YAML configuration from proxy nodes
 */
class ClashBuilder {
    private array $config;
    private array $nodes;
    private array $rules;

    /**
     * Build Clash configuration
     *
     * @param array $nodes Array of ProxyNode
     * @param array $rules Array of rules
     * @return array Clash configuration array
     */
    public function build(array $nodes, array $rules = []): array {
        $this->nodes = $nodes;
        $this->rules = $rules;

        $this->initConfig();
        $this->addProxies();
        $this->addProxyGroups();
        $this->addRules();

        return $this->config;
    }

    /**
     * Initialize base configuration
     */
    private function initConfig(): void {
        $this->config = [
            'port' => 7890,
            'socks-port' => 7891,
            'allow-lan' => false,
            'mode' => 'Rule',
            'log-level' => 'info',
            'external-controller' => '127.0.0.1:9090',
            'proxies' => [],
            'proxy-groups' => [],
            'rules' => []
        ];
    }

    /**
     * Add proxy nodes
     */
    private function addProxies(): void {
        foreach ($this->nodes as $node) {
            $proxy = $this->convertNode($node);
            if ($proxy !== null) {
                $this->config['proxies'][] = $proxy;
            }
        }
    }

    /**
     * Convert ProxyNode to Clash proxy format
     *
     * @param ProxyNode $node
     * @return array|null
     */
    private function convertNode(ProxyNode $node): ?array {
        $proxy = [
            'name' => $node->tag,
            'type' => $node->type,
            'server' => $node->server,
            'port' => $node->server_port,
        ];

        switch ($node->type) {
            case 'vmess':
                $proxy['uuid'] = $node->uuid;
                $proxy['alterId'] = 0;
                $proxy['cipher'] = 'auto';
                break;

            case 'vless':
                $proxy['uuid'] = $node->uuid;
                if ($node->flow) {
                    $proxy['flow'] = $node->flow;
                }
                break;

            case 'shadowsocks':
                $proxy['password'] = $node->password;
                $proxy['cipher'] = $node->method;
                break;

            case 'trojan':
                $proxy['password'] = $node->password;
                break;

            default:
                return null;
        }

        // Add TLS config
        if ($node->tls !== null && $node->tls->enabled) {
            $proxy['tls'] = true;
            if ($node->tls->server_name) {
                $proxy['servername'] = $node->tls->server_name;
            }
            if ($node->tls->insecure) {
                $proxy['skip-cert-verify'] = true;
            }
        }

        // Add transport config
        if ($node->transport !== null) {
            $proxy['network'] = $node->transport->type;

            if ($node->transport->type === 'ws') {
                $proxy['ws-opts'] = [
                    'path' => $node->transport->path ?? '/',
                ];
                if ($node->transport->host) {
                    $proxy['ws-opts']['headers'] = ['Host' => $node->transport->host];
                }
            } elseif ($node->transport->type === 'grpc') {
                $proxy['grpc-opts'] = [
                    'grpc-service-name' => $node->transport->service_name ?? ''
                ];
            }
        }

        return $proxy;
    }

    /**
     * Add proxy groups
     */
    private function addProxyGroups(): void {
        $proxyNames = array_column($this->config['proxies'], 'name');

        $this->config['proxy-groups'] = [
            [
                'name' => 'PROXY',
                'type' => 'select',
                'proxies' => $proxyNames
            ],
            [
                'name' => 'AUTO',
                'type' => 'url-test',
                'proxies' => $proxyNames,
                'url' => 'http://www.gstatic.com/generate_204',
                'interval' => 300
            ],
            [
                'name' => 'Fallback',
                'type' => 'fallback',
                'proxies' => $proxyNames,
                'url' => 'http://www.gstatic.com/generate_204',
                'interval' => 300
            ]
        ];
    }

    /**
     * Add rules
     */
    private function addRules(): void {
        foreach ($this->rules as $rule) {
            $outbound = $rule['outbound'] ?? 'PROXY';

            // Add site rules
            foreach ($rule['site_rules'] ?? [] as $siteRule) {
                $this->config['rules'][] = "DOMAIN-SUFFIX,{$siteRule},{$outbound}";
            }

            // Add IP rules
            foreach ($rule['ip_rules'] ?? [] as $ipRule) {
                if (strpos($ipRule, 'geoip:') === 0) {
                    $country = substr($ipRule, 6);
                    $this->config['rules'][] = "GEOIP,{$country},{$outbound}";
                } else {
                    $this->config['rules'][] = "IP-CIDR,{$ipRule},{$outbound}";
                }
            }
        }

        // Add final rule
        $this->config['rules'][] = 'MATCH,PROXY';
    }
}
