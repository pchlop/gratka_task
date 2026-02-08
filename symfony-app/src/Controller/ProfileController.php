<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\User;
use App\Service\AuthService;
use App\Service\PhotoImportService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ProfileController extends AbstractController
{

    public function __construct(
        private AuthService $authService,
        private PhotoImportService $photoImportService
    ) {}

    #[Route('/profile', name: 'profile')]
    public function profile(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->authService->checkAuthenticateUser($request);

        if (!$user) {
            return $this->redirectToRoute('home');
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/save-api-token', name:'save_api_token', methods: ['POST'])]
    public function saveApiToken(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->authService->checkAuthenticateUser($request);

        if (!$user) {
            return $this->redirectToRoute('home');
        }

        $apiToken = $request->request->get('api_token');

        if ($apiToken) {
            $user->setApiToken($apiToken);
            $em->flush();

            $this->addFlash('success','API Token saved successful!');
        }

        $previousUrl = $request->headers->get('referer') ?? $this->generateUrl('home');
        return $this->redirect($previousUrl);
    }

    #[Route('/import-photos-form-api', name:'import_photos_from_api')]
    public function importPhotosFromApi(Request $request, EntityManagerInterface $em, HttpClientInterface $client): Response
    {
        $user = $this->authService->checkAuthenticateUser($request);

        if (!$user) {
            return $this->redirectToRoute('home');
        }

        $photosData = $this->photoImportService->fetchPhotosFromApi($user->getApiToken());
        
        if ($photosData) {
            $this->photoImportService->importPhotos($user, $photosData);

            $this->addFlash('success','Photos imported successful!');
        } else {

            $this->addFlash('error','Photos import failed!');
        }

        $previousUrl = $request->headers->get('referer') ?? $this->generateUrl('home');
        return $this->redirect($previousUrl);
    }

}
