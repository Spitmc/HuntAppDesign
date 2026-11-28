<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Team;
use App\Entity\User;
use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Repository\BelongToRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Who can do what on a team, according to their role in it:
 *  - TEAM_VIEW   : every member (owner, editor, viewer)
 *  - TEAM_EDIT   : owner and editor (change the name and the description)
 *  - TEAM_MANAGE : owner only (members, roles, deletion)
 * An application admin can do everything.
 *
 * @extends Voter<string, Team>
 */
final class TeamVoter extends Voter
{
    public const VIEW = 'TEAM_VIEW';
    public const EDIT = 'TEAM_EDIT';
    public const MANAGE = 'TEAM_MANAGE';

    public function __construct(
        private readonly BelongToRepository $belongToRepository,
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::MANAGE], true) && $subject instanceof Team;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($this->accessDecisionManager->decide($token, [rolesEnum::ROLE_ADMIN->value])) {
            return true;
        }

        $role = $this->belongToRepository->findMembership($user, $subject)?->getTeamRole();

        return match ($attribute) {
            self::VIEW => null !== $role,
            self::EDIT => \in_array($role, [teamRolesEnum::ROLE_OWNER->value, teamRolesEnum::ROLE_EDITOR->value], true),
            self::MANAGE => teamRolesEnum::ROLE_OWNER->value === $role,
            default => false,
        };
    }
}
