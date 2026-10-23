<?php

declare(strict_types=1);

namespace App\Tests\Support\Helper;

use Codeception\Lib\Interfaces\DependsOnModule;
use Codeception\Module;
use Codeception\Module\Symfony;
use Codeception\TestInterface;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;
use Zenstruck\Foundry\Configuration;

class EntityManagerReset extends Module implements DependsOnModule
{
    private Symfony $symfony;
    protected string $dependencyMessage = <<<EOF
Set Symfony as dependent module:

modules:
    enabled:
        - \App\Tests\Support\Helper\EntityManagerReset:
            depends: Symfony
EOF;

    /**
     * @var array<string, ?string>
     */
    protected array $config = [
        'depends' => null,
    ];

    /**
     * @return array<string, string>
     */
    public function _depends(): array
    {
        return [Symfony::class => $this->dependencyMessage];
    }

    public function _inject(Symfony $symfony): void
    {
        $this->symfony = $symfony;
    }

    /**
     * Executed before tests.
     *
     * Fix "The EntityManager is closed" after test failure. If EntityManager is closed, reset it.
     */
    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        /** @var ManagerRegistry $doctrine */
        $doctrine = $this->symfony->grabService('doctrine');
        /** @var EntityManager $manager */
        $manager = $doctrine->getManager();
        if (!$manager->isOpen()) {
            $doctrine->resetManager();
        }
    }

    /**
     * The kernel is rebooted for each test but Foundry keeps the configuration (and thus the
     * EntityManager) of the first boot: shut it down so that the next kernel boot recreates it.
     */
    public function _after(TestInterface $test): void
    {
        parent::_after($test);
        if (Configuration::isBooted()) {
            Configuration::shutdown();
        }
    }
}
