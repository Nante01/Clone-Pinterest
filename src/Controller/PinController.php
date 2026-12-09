<?php

namespace App\Controller;

use App\Entity\Pin;
use App\Entity\User;
use App\Form\PinType;
use App\Repository\PinRepository;
use App\Security\PinVoter;
use App\Service\ImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PinController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ImageUploader $uploader,
    ) {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, PinRepository $pins): Response
    {
        $search = trim((string) $request->query->get('q', ''));

        return $this->render('pin/index.html.twig', [
            'pins' => $pins->findLatest($search),
            'search' => $search,
        ]);
    }

    #[Route('/pins/new', name: 'app_pin_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request): Response
    {
        $pin = new Pin();
        $form = $this->createForm(PinType::class, $pin);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $pin->setAuthor($user);
            $this->storeImage($pin, $form->get('imageFile')->getData());

            $this->em->persist($pin);
            $this->em->flush();

            $this->addFlash('success', 'Ton épingle a été publiée.');

            return $this->redirectToRoute('app_pin_show', ['id' => $pin->getId()]);
        }

        return $this->render('pin/new.html.twig', ['form' => $form], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/pins/{id<\d+>}', name: 'app_pin_show', methods: ['GET'])]
    public function show(Pin $pin, PinRepository $pins): Response
    {
        return $this->render('pin/show.html.twig', [
            'pin' => $pin,
            'more' => $pins->findMoreFromAuthor($pin),
        ]);
    }

    #[Route('/pins/{id<\d+>}/edit', name: 'app_pin_edit', methods: ['GET', 'POST'])]
    #[IsGranted(PinVoter::EDIT, subject: 'pin')]
    public function edit(Pin $pin, Request $request): Response
    {
        $form = $this->createForm(PinType::class, $pin, ['require_image' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('imageFile')->getData();
            if ($file instanceof UploadedFile) {
                $old = $pin->getImageName();
                $this->storeImage($pin, $file);
                $this->uploader->remove($old);
            }
            $pin->touch();
            $this->em->flush();

            $this->addFlash('success', 'Ton épingle a été modifiée.');

            return $this->redirectToRoute('app_pin_show', ['id' => $pin->getId()]);
        }

        return $this->render('pin/edit.html.twig', ['pin' => $pin, 'form' => $form], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/pins/{id<\d+>}/delete', name: 'app_pin_delete', methods: ['POST'])]
    #[IsGranted(PinVoter::DELETE, subject: 'pin')]
    public function delete(Pin $pin, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-pin-'.$pin->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'La suppression a expiré, réessaie.');

            return $this->redirectToRoute('app_pin_show', ['id' => $pin->getId()]);
        }

        $image = $pin->getImageName();
        $this->em->remove($pin);
        $this->em->flush();
        $this->uploader->remove($image);

        $this->addFlash('success', 'Ton épingle a été supprimée.');

        return $this->redirectToRoute('app_home');
    }

    private function storeImage(Pin $pin, UploadedFile $file): void
    {
        [$name, $width, $height] = $this->uploader->upload($file, (string) $pin->getTitle());
        $pin->setImageName($name)->setImageSize($width, $height);
    }
}
