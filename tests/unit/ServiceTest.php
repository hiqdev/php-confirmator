<?php
/**
 * Library for confirmation tokens.
 *
 * @link      https://github.com/hiqdev/php-confirmator
 * @package   php-confirmator
 * @license   BSD-3-Clause
 * @copyright Copyright (c) 2016-2017, HiQDev (http://hiqdev.com/)
 */

namespace hiqdev\php\confirmator\tests\unit;

use hiqdev\php\confirmator\FileStorage;
use hiqdev\php\confirmator\Service;
use hiqdev\php\confirmator\Token;

class ServiceTest extends \PHPUnit\Framework\TestCase
{
    public $service;
    public $storage;

    public $action = 'restore-password';
    public $username = 'somebody';
    public $notAfter;
    public $notBefore;

    protected function setUp(): void
    {
        $this->storage = new FileStorage(dirname(__DIR__) . '/tokens');
        $this->service = new Service($this->storage);
        $this->notAfter = date('Y-m-d H:i:s', time() + 3600);
        $this->notBefore = date('Y-m-d H:i:s', time() - 3600);
    }

    protected function tearDown(): void
    {
        $this->storage = null;
        $this->service = null;
    }

    public function issueToken()
    {
        return $this->service->issueToken([
            'action'    => $this->action,
            'username'  => $this->username,
            'notAfter'  => $this->notAfter,
            'notBefore' => $this->notBefore,
        ]);
    }

    public function testCheckToken()
    {
        $token = $this->issueToken();
        $this->assertTrue($this->service->checkToken($token, [
            'action'    => $this->action,
            'username'  => $this->username,
        ]));
        $this->assertTrue($this->service->checkToken((string) $token, [
            'action'    => $this->action,
            'username'  => $this->username,
        ]));
        $this->assertFalse($this->service->checkToken((string) $token, [
            'action'    => 'other',
        ]));
    }

    public function testOutdatedToken()
    {
        $token = $this->service->issueToken([
            'notAfter' => $this->notBefore,
        ]);
        $this->assertFalse($token->check([]));
        $token = $this->service->issueToken([
            'notBefore' => $this->notAfter,
        ]);
        $this->assertFalse($token->check([]));
    }

    public function testTokenEndsAtTillTimeWhenNotAfterIsNotGiven()
    {
        $tillTime = date('c', time() - 1);

        $token = $this->service->issueToken(['till_time' => $tillTime]);

        $this->assertSame(date('Y-m-d H:i:s', strtotime($tillTime)), $token->get('notAfter'));
        $this->assertFalse($token->check([]));
    }

    public function testTokenWithoutAnyEndLivesAWeek()
    {
        $before = time();

        $token = $this->service->issueToken([]);

        $this->assertEqualsWithDelta($before + 7 * 24 * 3600, strtotime($token->get('notAfter')), 5);
    }

    public function testGeneratedStringsHaveTheAskedLengthAndAreNotRepeated()
    {
        $token = $this->issueToken();

        $strings = array_map(fn () => $token->genString(), range(1, 100));

        $this->assertSame(array_fill(0, 100, 32), array_map('strlen', $strings));
        $this->assertCount(100, array_unique($strings));
    }

    public function testFindToken()
    {
        $tokenString = (string) $this->issueToken();
        $token = $this->service->findToken($tokenString);
        $this->assertInstanceOf(Token::class, $token);
        $this->assertSame($this->action, $token->get('action'));
        $this->assertSame($this->username, $token->get('username'));
        $this->assertSame(null, $token->get('nonExistentField'));
    }
}
