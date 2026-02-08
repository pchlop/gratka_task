<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Likes\LikeRepository;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="home")
     * @return JsonResponse
     */
    #[Route(path:"/", name:"home", methods: ["GET", "POST"])]
    public function index(Request $request, EntityManagerInterface $em, ManagerRegistry $managerRegistry): Response
    {
        $photoRepository = new PhotoRepository($managerRegistry);
        $likeRepository = new LikeRepository($managerRegistry);

        if ($request->query->all()) {
        $filters = [
            'location' => $request->query->get('location'),
            'camera' => $request->query->get('camera'),
            'username' => $request->query->get('username'),
            'taken_at' => $request->query->get('taken_at'),
            'description' => $request->query->get('description'),
        ];
        $photos = $photoRepository->findFilteredWithUsers($filters);
    } else {
        $photos = $photoRepository->findAllWithUsers();
    }

        $session = $request->getSession();
        $userId = $session->get('user_id');
        $currentUser = null;
        $userLikes = [];

        if ($userId) {
            $currentUser = $em->getRepository(User::class)->find($userId);

            if ($currentUser) {
                foreach ($photos as $photo) {
                    $likeRepository->setUser($currentUser);
                    $userLikes[$photo->getId()] = $likeRepository->hasUserLikedPhoto($photo);
                }
            }
        }

        $filterOptions = $photoRepository->getFilterOptions();

        return $this->render('home/index.html.twig', [
            'photos' => $photos,
            'currentUser' => $currentUser,
            'userLikes' => $userLikes,
            'filterOptions' => $filterOptions,
            'filters' => $filters ?? [],
        ]);
    }
}
