<?php

declare(strict_types= 1);

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class AuthService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function checkAuthenticateUser(Request $request): ?User
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return null;
        }

        $user = $this->em->getRepository(User::class)->find($userId);

        if (!$user) {
            $session->clear();
            return null;
        }

        return $user;
    }
}