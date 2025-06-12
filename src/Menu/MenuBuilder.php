<?php

namespace App\Menu;

use Knp\Menu\FactoryInterface;
use Knp\Menu\ItemInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class MenuBuilder
{
    public function __construct(
        private readonly FactoryInterface $factory,
        private readonly AuthorizationCheckerInterface $authChecker,
        private readonly TokenStorageInterface $tokenStorage
    ) {}

    public function createProfileMenu(array $options = []): ItemInterface
    {
        $menu = $this->factory->createItem('root', [
            'childrenAttributes' => ['class' => 'nav navbar-nav navbar-right']
        ]);

        if ($this->authChecker->isGranted('ROLE_CONSUMER')) {
            $user = $this->tokenStorage->getToken()?->getUser();

            if ($user) {
                $menu->addChild($user->getUserName(), [
                    'route' => 'datahub_user_users_show',
                    'routeParameters' => ['username' => $user->getUsername()],
                    'linkAttributes' => ['class' => 'logged-in-user']
                ]);
            }

            $menu->addChild('Logout', [
                'route' => 'logout',
                'linkAttributes' => ['class' => 'logout']
            ]);
        } else {
            $menu->addChild('Login', [
                'route' => 'login',
                'linkAttributes' => ['class' => 'login']
            ]);
        }

        return $menu;
    }

    public function createMainMenu(array $options = []): ItemInterface
    {
        $menu = $this->factory->createItem('root', [
            'childrenAttributes' => ['class' => 'nav navbar-nav main-nav']
        ]);

        $menu->addChild('Dashboard', ['route' => 'index']);

        if ($this->authChecker->isGranted('ROLE_ADMIN')) {
            $adminMenu = $menu->addChild('Administration', [
                'route' => 'datahub_user_users_index',
                'childrenAttributes' => ['class' => 'list-group'],
                'linkAttributes' => ['class' => 'admin-administration']
            ]);

            $adminMenu->addChild('Users', [
                'route' => 'datahub_user_users_index',
                'attributes' => ['class' => 'list-group-item'],
                'linkAttributes' => ['class' => 'admin-users']
            ]);

/*            $adminMenu->addChild('OAuth Clients', [
                'route' => 'datahub_oauth_clients_index',
                'attributes' => ['class' => 'list-group-item'],
                'linkAttributes' => ['class' => 'admin-oauth-clients']
            ]);*/
        }

        $menu->addChild('REST API', [
            'route' => 'nelmio_api_doc_index',
            'linkAttributes' => ['class' => 'docs-rest-api']
        ]);

        $menu->addChild('OAI-PMH', [
            'route' => 'datahub_static_docs_oai',
            'linkAttributes' => ['class' => 'docs-oai-pmh']
        ]);

        return $menu;
    }
}
