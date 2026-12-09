<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    #[Route('/u/{username}', name: 'app_profile', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['username' => 'username'])] User $user): Response
    {
        return $this->render('profile/show.html.twig', ['profile' => $user]);
    }
}
