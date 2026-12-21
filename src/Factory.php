<?php

namespace Chengxinyun;

/**
 * @method static \Chengxinyun\api\Callback Callback($config, $httpClient = null)
 * @method static \Chengxinyun\api\FreelanceContract FreelanceContract($config, $httpClient = null)
 * @method static \Chengxinyun\api\Invoice Invoice($config, $httpClient = null)
 * @method static \Chengxinyun\api\Merchant Merchant($config, $httpClient = null)
 * @method static \Chengxinyun\api\Recharge Recharge($config, $httpClient = null)
 * @method static \Chengxinyun\api\Salary Salary($config, $httpClient = null)
 * @method static \Chengxinyun\api\DutyPaidProof DutyPaidProof($config, $httpClient = null)
 */
class Factory
{
    private static $objects = [];

    public static function __callStatic(string $name, array $arguments)
    {
        $classes = [
            'callback' => api\Callback::class,
            'freelancecontract' => api\FreelanceContract::class,
            'invoice' => api\Invoice::class,
            'merchant' => api\Merchant::class,
            'recharge' => api\Recharge::class,
            'salary' => api\Salary::class,
            'dutypaidproof' => api\DutyPaidProof::class,
        ];
        $key = strtolower($name);
        if (!isset($classes[$key])) {
            throw new \BadMethodCallException('Unknown API service: ' . $name);
        }
        if (!$arguments || count($arguments) > 2) {
            throw new \InvalidArgumentException('Provide a secret key/configuration and optionally an HTTP client.');
        }
        // Each call owns its mutable environment and callback payload.
        $class = $classes[$key];
        return new $class(...$arguments);
    }

    /** Explicitly managed legacy registry. Factory calls never reuse these objects. */
    public static function set(string $key, $object): void
    {
        self::$objects[$key] = $object;
    }

    public static function get(string $key)
    {
        return self::$objects[$key] ?? null;
    }

    public static function clear(): void
    {
        self::$objects = [];
    }
}
