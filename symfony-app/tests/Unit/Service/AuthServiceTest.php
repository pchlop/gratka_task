<?php

declare(strict_types= 1);

namespace App\Tests\Service;

use App\Service\AuthService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;

class AuthServiceTest extends TestCase {
    
    private AuthService $authService;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->authService = new AuthService($this->entityManager);
    }

    public function testCheckAuthenticateUserNoSessionId(): void {
        $request = $this->createMock(Request::class);
        $session = $this->createMock(Session::class);

        $session->expects(self::once())->method('get')->with('user_id')->willReturn(null);
        $request->expects(self::once())->method('getSession')->willReturn($session);

        $result = $this->authService->checkAuthenticateUser($request);

        self::assertNull($result);
    }

    
}