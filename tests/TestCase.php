<?php

namespace Tests;

use Illuminate\Database\Connectors\SQLiteConnector;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * In testing (sqlite :memory:), share one SQLite PDO across default, mysql, and mysql2
     * connections and register MySQL-compatible scalar functions so Koha/Satellite queries run locally.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') === 'sqlite') {
            $sqliteConfig = $app['config']->get('database.connections.sqlite');
            $app['config']->set('database.connections.mysql', $sqliteConfig);
            $app['config']->set('database.connections.mysql2', $sqliteConfig);

            $sharedPdo = null;
            $app->make('db')->extend('sqlite', function (array $config) use (&$sharedPdo) {
                if ($sharedPdo === null) {
                    $sharedPdo = (new SQLiteConnector())->connect($config);
                    self::registerMysqlCompatFunctions($sharedPdo);
                }

                return new SQLiteConnection($sharedPdo, $config['database'], $config['prefix'] ?? '', $config);
            });
        }

        return $app;
    }

    private static function registerMysqlCompatFunctions(\PDO $pdo): void
    {
        $pdo->sqliteCreateFunction('LEFT', fn ($str, $len) => substr((string) $str, 0, (int) $len), 2);
        $pdo->sqliteCreateFunction('CHAR_LENGTH', fn ($str) => mb_strlen((string) ($str ?? '')), 1);
        $pdo->sqliteCreateFunction('YEAR', fn ($dt) => ($ts = strtotime((string) $dt)) !== false ? (int) date('Y', $ts) : null, 1);
        $pdo->sqliteCreateFunction('MONTH', fn ($dt) => ($ts = strtotime((string) $dt)) !== false ? (int) date('n', $ts) : null, 1);
        $pdo->sqliteCreateFunction('FLOOR', fn ($n) => (int) floor((float) $n), 1);
        $pdo->sqliteCreateFunction('CURDATE', fn () => date('Y-m-d'), 0);
        $pdo->sqliteCreateFunction('NOW', fn () => date('Y-m-d H:i:s'), 0);
        $pdo->sqliteCreateFunction('CONCAT', fn (...$args) => implode('', array_map(fn ($v) => (string) ($v ?? ''), $args)));
        $pdo->sqliteCreateFunction('CONCAT_WS', function ($sep, ...$args) {
            $nonEmpty = array_filter($args, fn ($v) => $v !== null && $v !== '');
            return implode((string) $sep, $nonEmpty);
        });
        $pdo->sqliteCreateFunction('DATE_FORMAT', function ($dt, $fmt) {
            $ts = strtotime((string) $dt);
            if ($ts === false) {
                return '';
            }
            return match ($fmt) {
                '%Y-%m-01' => date('Y-m-01', $ts),
                '%Y-%m' => date('Y-m', $ts),
                '%Y%m' => date('Ym', $ts),
                '%Y-%m-%d' => date('Y-m-d', $ts),
                '%Y' => date('Y', $ts),
                default => date('Y-m-d H:i:s', $ts),
            };
        }, 2);
        $pdo->sqliteCreateFunction('ExtractValue', fn ($xml, $xpath) => '', 2);
    }
}
