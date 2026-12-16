<?php

namespace Tests;

use Illuminate\Database\Connectors\SQLiteConnector;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static ?\PDO $sharedMemoryPdo = null;

    /**
     * In testing (sqlite), point default, mysql, and mysql2 to a single shared in-memory SQLite PDO
     * and register MySQL-compatible scalar functions so Koha/Satellite queries run cleanly without file locks.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') === 'sqlite') {
            $sqliteConfig = $app['config']->get('database.connections.sqlite');
            $sqliteConfig['database'] = ':memory:';

            $app['config']->set('database.connections.sqlite', $sqliteConfig);
            $app['config']->set('database.connections.mysql', array_merge($sqliteConfig, ['name' => 'mysql']));
            $app['config']->set('database.connections.mysql2', array_merge($sqliteConfig, ['name' => 'mysql2']));
            $app['config']->set('database.connections.satellite', array_merge($sqliteConfig, ['name' => 'satellite']));

            $db = $app->make('db');
            $db->extend('sqlite', function (array $config, string $name) {
                if (self::$sharedMemoryPdo === null) {
                    $pdo = (new SQLiteConnector())->connect(['driver' => 'sqlite', 'database' => ':memory:']);
                    self::registerMysqlCompatFunctions($pdo);
                    self::$sharedMemoryPdo = $pdo;
                }

                $config['name'] = $name;

                return new SQLiteConnection(self::$sharedMemoryPdo, ':memory:', $config['prefix'] ?? '', $config);
            });

            $db->purge('sqlite');
            $db->purge('mysql');
            $db->purge('mysql2');
            $db->purge('satellite');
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
