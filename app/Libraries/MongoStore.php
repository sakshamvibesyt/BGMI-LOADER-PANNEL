<?php
namespace App\Libraries;

use MongoDB\Client;
use MongoDB\Database;
use RuntimeException;

final class MongoStore
{
    private static ?Client $client = null;
    private static ?Database $database = null;
    private static bool $initialized = false;

    public static function database(): Database
    {
        if (self::$database !== null) return self::$database;
        $uri = getenv('MONGODB_URI') ?: env('MONGODB_URI');
        $name = getenv('MONGODB_DATABASE') ?: env('MONGODB_DATABASE', 'online_panel');
        if (!$uri) throw new RuntimeException('MONGODB_URI is not configured.');
        if (!extension_loaded('mongodb')) throw new RuntimeException('The PHP mongodb extension is not installed.');
        self::$client = new Client($uri);
        self::$database = self::$client->selectDatabase($name);
        self::initialize();
        return self::$database;
    }

    private static function initialize(): void
    {
        if (self::$initialized) return;
        self::$initialized = true;
        $db = self::$database;
        // Minimal safe defaults: the panel remains offline until an administrator enables it.
        $db->selectCollection('modname')->updateOne(['id'=>1], ['$setOnInsert'=>['id'=>1,'modname'=>'PANEL NAME NOT SET']], ['upsert'=>true]);
        $db->selectCollection('onoff')->updateOne(['id'=>11], ['$setOnInsert'=>['id'=>11,'status'=>'off','myinput'=>'Server configuration required.']], ['upsert'=>true]);
        $db->selectCollection('_ftext')->updateOne(['id'=>1], ['$setOnInsert'=>['id'=>1,'_status'=>'NOT CONFIGURED','_ftext'=>'Configure panel text']], ['upsert'=>true]);
        $db->selectCollection('users')->createIndex(['username'=>1], ['unique'=>true, 'name'=>'uniq_users_username']);
        $db->selectCollection('keys_code')->createIndex(['user_key'=>1], ['unique'=>true, 'name'=>'uniq_keys_user_key']);
        $db->selectCollection('referral_code')->createIndex(['code'=>1], ['unique'=>true, 'name'=>'uniq_referral_code']);
        // Optional first-admin bootstrap. Set both values as Render environment variables.
        $adminName = getenv('PANEL_ADMIN_USERNAME') ?: '';
        $adminPass = getenv('PANEL_ADMIN_PASSWORD') ?: '';
        $users = $db->selectCollection('users');
        if ($adminName !== '' && $adminPass !== '' && $users->countDocuments([]) === 0) {
            $hash = md5('XquxmymXDtWRA66D' . $adminPass);
            $users->insertOne([
                'id_users' => 1,
                'username' => $adminName,
                'fullname' => 'Administrator',
                'saldo' => 0,
                'level' => 1,
                'status' => 1,
                'uplink' => '',
                'password' => password_hash($hash, PASSWORD_DEFAULT, ['cost' => 8]),
                'user_ip' => '',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->selectCollection('_counters')->updateOne(['_id'=>'users'], ['$set'=>['seq'=>1]], ['upsert'=>true]);
        }
    }

    public static function collection(string $name)
    {
        return self::database()->selectCollection($name);
    }
}
