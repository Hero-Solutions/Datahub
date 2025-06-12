<?php

namespace App\Controller;

use App\Document\AccessToken;
use App\Document\Client;
use App\Document\RefreshToken;
use App\DTO\ClientCreateAssembler;
use App\DTO\ClientEditAssembler;
use App\Form\ClientCreateFormType;
use App\Form\ClientDeleteFormType;
use App\Form\ClientEditFormType;
use App\Form\ClientRevokeFormType;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/client')]
class ClientController extends AbstractController
{
    private DocumentManager $dm;
    private ClientCreateAssembler $createAssembler;
    private ClientEditAssembler $editAssembler;

    public function __construct(
        DocumentManager       $dm,
        ClientCreateAssembler $createAssembler,
        ClientEditAssembler   $editAssembler
    )
    {
        $this->dm = $dm;
        $this->createAssembler = $createAssembler;
        $this->editAssembler = $editAssembler;
    }

    #[Route('/add', name: 'datahub_oauth_client_add', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CONSUMER')]
    public function add(Request $request): Response
    {
        $client = new Client();
        $clientCreateData = $this->createAssembler->createDTO($client);

        $form = $this->createForm(ClientCreateFormType::class, $clientCreateData);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $client = $this->createAssembler->updateProfile($client, $clientCreateData);
            $client->setUser($this->getUser());

            $this->dm->persist($client);
            $this->dm->flush();

            $this->addFlash('success', sprintf('OAuth client %s created successfully.', $client->getApplicationName()));

            return $this->redirectToRoute('datahub_user_users_show', [
                'username' => $this->getUser()->getUserIdentifier(),
            ]);
        }

        return $this->render('oauth/client/create_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Create a new client',
        ]);
    }

    #[Route('/{externalId}', name: 'datahub_oauth_client_show', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function show(string $externalId): Response
    {
        $client = $this->dm->getRepository(Client::class)->findOneBy(['externalId' => $externalId]);

        if (!$client) {
            throw $this->createNotFoundException();
        }

        $currentUser = $this->getUser();

        if ($currentUser->getId() !== $client->getUser()->getId()) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
        }

        return $this->render('oauth/client/client.html.twig', [
            'client' => $client,
        ]);
    }

    #[Route('/{externalId}/edit', name: 'datahub_oauth_client_edit', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function edit(Request $request, string $externalId): Response
    {
        $client = $this->dm->getRepository(Client::class)->findOneBy(['externalId' => $externalId]);

        if (!$client) {
            throw $this->createNotFoundException();
        }

        $currentUser = $this->getUser();

        if ($currentUser->getId() !== $client->getUser()->getId()) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
        }

        $clientEditData = $this->editAssembler->createDTO($client);

        $form = $this->createForm(ClientEditFormType::class, $clientEditData);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $client = $this->editAssembler->updateEntity($client, $clientEditData);

            $this->dm->persist($client);
            $this->dm->flush();

            $this->addFlash('success', sprintf('OAuth client %s was successfully updated.', $client->getApplicationName()));

            return $this->render('oauth/client/client.html.twig', [
                'client' => $client,
            ]);
        }

        return $this->render('oauth/client/edit_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Edit an OAuth client',
        ]);
    }

    #[Route('/{externalId}/delete', name: 'datahub_oauth_client_delete', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function delete(Request $request, string $externalId): Response
    {
        $client = $this->dm->getRepository(Client::class)->findOneBy(['externalId' => $externalId]);

        if (!$client) {
            throw $this->createNotFoundException();
        }

        $currentUser = $this->getUser();

        if ($currentUser->getId() !== $client->getUser()->getId()) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
        }

        $form = $this->createForm(ClientDeleteFormType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->getClickedButton() && 'deleteClientBtn' === $form->getClickedButton()->getName()) {
                $this->dm->remove($client);
                $this->dm->flush();

                $this->addFlash('success', sprintf('Client %s removed successfully.', $client->getApplicationName()));

                return $this->redirectToRoute('datahub_user_users_show', [
                    'username' => $client->getUser()->getUserIdentifier(),
                ]);
            }

            if ($form->getClickedButton() && 'cancelDeleteClientBtn' === $form->getClickedButton()->getName()) {
                return $this->redirectToRoute('datahub_oauth_client_show', [
                    'externalId' => $client->getExternalId(),
                ]);
            }
        }

        return $this->render('oauth/client/delete_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Delete OAuth client',
        ]);
    }

    #[Route('/{externalId}/revoke', name: 'datahub_oauth_client_revoke_tokens', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function revokeTokens(Request $request, string $externalId, DocumentManager $dm): Response
    {
        $client = $dm->getRepository(Client::class)->findOneBy(['externalId' => $externalId]);

        if (!$client) {
            throw $this->createNotFoundException('Client not found.');
        }

        $currentUser = $this->getUser();
        $clientOwner = $client->getUser();

        if ($currentUser->getId() !== $clientOwner->getId()) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN', null, 'Access denied.');
        }

        $form = $this->createForm(ClientRevokeFormType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->getClickedButton() && 'revokeTokensBtn' === $form->getClickedButton()->getName()) {
                $accessTokens = $dm->getRepository(AccessToken::class)->findBy(['client' => $client]);
                foreach ($accessTokens as $token) {
                    $dm->remove($token);
                }

                $refreshTokens = $dm->getRepository(RefreshToken::class)->findBy(['client' => $client]);
                foreach ($refreshTokens as $token) {
                    $dm->remove($token);
                }

                $dm->flush();

                $this->addFlash('success', sprintf('Tokens for client "%s" have been successfully revoked.', $client->getApplicationName()));
            }

            return $this->redirectToRoute('datahub_user_users_show', ['username' => $clientOwner->getUsername()]);
        }

        return $this->render('oauth/client/revoke_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Revoke OAuth tokens for this client',
        ]);
    }
}