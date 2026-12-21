<?php

namespace Chengxinyun\Console;

use Chengxinyun\Config;
use Chengxinyun\Exception\ApiException;
use Chengxinyun\Exception\InvalidResponseException;
use Chengxinyun\Exception\TransportException;
use Chengxinyun\api;

final class Application
{
    private $httpClient;

    public function __construct($httpClient = null)
    {
        $this->httpClient = $httpClient;
    }

    /** Returns an exit code; callers own the output/error streams. */
    public function run(array $arguments, $output, $error): int
    {
        try {
            list($positionals, $options) = $this->arguments($arguments);
            if (isset($options['help']) || !$arguments) {
                fwrite($output, $this->help());
                return 0;
            }
            if (isset($options['list'])) {
                foreach ($this->services() as $name => $class) {
                    $reflection = new \ReflectionClass($class);
                    foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                        if ($method->getDeclaringClass()->getName() === $class) {
                            fwrite($output, $name . ' ' . $method->getName() . PHP_EOL);
                        }
                    }
                }
                return 0;
            }
            if (count($positionals) !== 2) {
                throw new \InvalidArgumentException('请指定服务和方法，例如 salary balance；用 --list 查看可用方法。');
            }
            list($service, $method) = $positionals;
            $class = null;
            foreach ($this->services() as $name => $candidate) {
                if (strcasecmp($name, $service) === 0) {
                    $class = $candidate;
                    break;
                }
            }
            if ($class === null || !method_exists($class, $method)) {
                throw new \InvalidArgumentException('未知服务或方法，请用 --list 查看可用方法。');
            }
            $reflection = new \ReflectionMethod($class, $method);
            if (!$reflection->isPublic() || $reflection->isStatic() || $reflection->getDeclaringClass()->getName() !== $class) {
                throw new \InvalidArgumentException('只能调用 --list 中的业务接口方法。');
            }
            if (isset($options['params']) && isset($options['params-file'])) {
                throw new \InvalidArgumentException('--params 和 --params-file 只能选择一个。');
            }
            $parameters = [];
            if (isset($options['params'])) {
                $parameters = $this->json($options['params']);
            } elseif (isset($options['params-file'])) {
                $parameters = $this->json($this->read($options['params-file']));
            }
            $config = isset($options['config']) ? $this->json($this->read($options['config'])) : [];
            $config = Config::fromEnvironment($config);
            $transport = isset($options['dry-run']) ? new PreviewHttpClient() : $this->httpClient;
            $instance = new $class($config, $transport);
            $response = $instance->$method($parameters);
            if ($transport instanceof PreviewHttpClient) {
                $this->writeJson($output, $transport->getRequest());
                return 0;
            }
            $this->writeJson($output, $response);
            return $response['status'] === 'S000' ? 0 : 1;
        } catch (ApiException $exception) {
            $this->writeJson($output, $exception->getResponse());
            return 1;
        } catch (\InvalidArgumentException $exception) {
            fwrite($error, $exception->getMessage() . PHP_EOL);
            return 2;
        } catch (TransportException | InvalidResponseException $exception) {
            fwrite($error, $exception->getMessage() . PHP_EOL);
            return 3;
        }
    }

    private function services(): array
    {
        return [
            'merchant' => api\Merchant::class,
            'freelanceContract' => api\FreelanceContract::class,
            'salary' => api\Salary::class,
            'recharge' => api\Recharge::class,
            'invoice' => api\Invoice::class,
            'dutyPaidProof' => api\DutyPaidProof::class,
        ];
    }

    private function arguments(array $arguments): array
    {
        $options = [];
        $positionals = [];
        $flags = ['help', 'list', 'dry-run'];
        $values = ['config', 'params', 'params-file'];
        for ($index = 0; $index < count($arguments); $index++) {
            $argument = $arguments[$index];
            if ($argument === '-h') {
                $argument = '--help';
            }
            if (substr($argument, 0, 2) !== '--') {
                $positionals[] = $argument;
                continue;
            }
            $parts = explode('=', substr($argument, 2), 2);
            $name = $parts[0];
            if (array_key_exists($name, $options)) {
                throw new \InvalidArgumentException('选项不能重复：--' . $name);
            }
            if (in_array($name, $flags, true) && count($parts) === 1) {
                $options[$name] = true;
            } elseif (in_array($name, $values, true)) {
                $value = $parts[1] ?? ($arguments[++$index] ?? null);
                if ($value === null || $value === '' || substr($value, 0, 2) === '--') {
                    throw new \InvalidArgumentException('选项需要一个值：--' . $name);
                }
                $options[$name] = $value;
            } else {
                throw new \InvalidArgumentException('未知选项或选项格式错误：--' . $name);
            }
        }
        return [$positionals, $options];
    }

    private function read(string $path): string
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \InvalidArgumentException('无法读取指定的 JSON 文件。');
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \InvalidArgumentException('无法读取指定的 JSON 文件。');
        }
        return $content;
    }

    private function json(string $json): array
    {
        // Windows PowerShell may write UTF-8 files with a BOM.
        $json = ltrim($json);
        if (substr($json, 0, 3) === "\xEF\xBB\xBF") {
            $json = ltrim(substr($json, 3));
        }
        $value = json_decode($json, true, 512, JSON_BIGINT_AS_STRING);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($value) || substr($json, 0, 1) !== '{') {
            throw new \InvalidArgumentException('配置和参数必须是有效的 UTF-8 JSON 对象。');
        }
        return $value;
    }

    private function writeJson($output, array $value): void
    {
        fwrite($output, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL);
    }

    private function help(): string
    {
        return <<<'HELP'
橙薪云 SDK 命令行

用法：php bin/chengxinyun.php <服务> <方法> [选项]

  --help, -h          查看帮助，不需要凭证
  --list              列出业务方法（含旧下划线别名），不需要凭证
  --config <文件>     JSON 配置文件，覆盖 CHENGXINYUN_* 进程环境变量
  --params <JSON>     JSON 请求参数，默认 {}
  --params-file <文件> 从 UTF-8 JSON 文件读取参数，与 --params 二选一
  --dry-run           校验参数并预览请求，不联网，隐藏签名；仍需配置密钥

示例：
  php bin/chengxinyun.php salary balance
  php bin/chengxinyun.php salary detail --params-file=examples/requests/salary-detail.json
  php bin/chengxinyun.php merchant listInfo --params={}

实际调用会向配置地址提交请求；发放、充值、开票等方法会执行对应业务。
退出码：0 成功/预览完成；1 平台业务失败；2 配置/参数错误；3 网络/响应错误。

HELP;
    }
}
