<?php

namespace App\Controller;

use App\Document\Client;
use App\Document\User;
use App\DTO\ProfileCreateAssembler;
use App\DTO\ProfileEditAssembler;
use App\Event\DataHubUserEvents;
use App\Form\ProfileCreateFormType;
use App\Form\ProfileDeleteFormType;
use App\Form\ProfileEditFormType;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends AbstractController
{
    private ProfileCreateAssembler $createAssembler;
    private ProfileEditAssembler $editAssembler;

    public function __construct(ProfileCreateAssembler $createAssembler, ProfileEditAssembler $editAssembler)
    {
        $this->createAssembler = $createAssembler;
        $this->editAssembler = $editAssembler;
    }

    #[Route('/profile/{username}', name: 'datahub_user_users_show')]
    public function show(Request $request, string $username, DocumentManager $dm): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $currentUser = $this->getUser();
        $user = $dm->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user) {
            throw $this->createNotFoundException();
        }

        if ($currentUser->getUsername() !== $username) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN', $currentUser, 'Unable to access this page!');
        }

        $clients = $dm->getRepository(Client::class)->findBy(['user' => $user]);

        return $this->render('user/profile/profile.html.twig', [
            'clients' => $clients,
            'user' => $user,
        ]);
    }

    #[Route('/profile/{username}/edit', name: 'datahub_user_users_edit')]
    public function edit(Request $request, string $username, DocumentManager $dm): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $currentUser = $this->getUser();
        $user = $dm->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user) {
            throw $this->createNotFoundException();
        }

        if ($currentUser->getUsername() !== $username) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN', $currentUser, 'Unable to access this page!');
        }

        $profileEditData = $this->editAssembler->createDTO($user);

        $form = $this->createForm(ProfileEditFormType::class, $profileEditData, [
            'create' => false,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->editAssembler->updateProfile($user, $profileEditData);
            $dm->persist($user);
            $dm->flush();

            $this->addFlash('success', 'User ' . $user->getUsername() . ' was edited successfully.');
            return $this->redirectToRoute('datahub_user_users_show', ['username' => $user->getUsername()]);
        }

        return $this->render('user/profile/edit_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Edit user ' . $user->getUsername(),
        ]);
    }

    #[Route('/profile/{username}/delete', name: 'datahub_user_users_delete')]
    public function delete(Request $request, string $username, DocumentManager $dm): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $currentUser = $this->getUser();
        $user = $dm->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user) {
            throw $this->createNotFoundException();
        }

        if ($currentUser->getUsername() === $username && $this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($currentUser->getUsername() !== $username) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN', $currentUser, 'Unable to access this page!');
        }

        $form = $this->createForm(ProfileDeleteFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->getClickedButton() && $form->getClickedButton()->getName() === 'deleteUserBtn') {
                $dm->remove($user);
                $dm->flush();

                $this->addFlash('success', 'User ' . $user->getUsername() . ' removed successfully.');
            }
            return $this->redirectToRoute('datahub_user_users_index');
        }

        return $this->render('user/profile/delete_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Delete user',
        ]);
    }

    #[Route('/add', name: 'datahub_user_users_add')]
    #[IsGranted('ROLE_ADMIN')]
    public function add(Request $request, DocumentManager $dm, EventDispatcherInterface $dispatcher): Response
    {
        $user = new User();

        $profileCreateData = $this->createAssembler->createDTO($user);

        $form = $this->createForm(ProfileCreateFormType::class, $profileCreateData);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $event = new FormEvent($form, $request);
            $dispatcher->dispatch($event, DataHubUserEvents::REGISTRATION_SUCCESS);

            $user = $this->createAssembler->updateProfile($user, $profileCreateData);
            $dm->persist($user);
            $dm->flush();

            $this->addFlash('success', 'User ' . $user->getUsername() . ' created successfully.');
            return $this->redirectToRoute('datahub_user_users_index');
        }

        return $this->render('user/profile/create_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Create a new user',
        ]);
    }
}
