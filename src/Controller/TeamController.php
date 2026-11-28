<?php

namespace App\Controller;

use App\Entity\BelongTo;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\rolesEnum;
use App\Enum\teamRolesEnum;
use App\Form\TeamFormType;
use App\Form\TeamMemberFormType;
use App\Repository\BelongToRepository;
use App\Repository\UserRepository;
use App\Security\Voter\TeamVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(rolesEnum::ROLE_DESIGNER->value)]
#[Route('/team')]
final class TeamController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BelongToRepository $belongToRepository,
    ) {
    }

    #[Route('', name: 'app_team', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('team/index.html.twig', [
            'memberships' => $this->belongToRepository->findByUserWithTeam($user),
            'roleLabels' => teamRolesEnum::labels(),
        ]);
    }

    #[Route('/create', name: 'app_team_create', methods: ['GET', 'POST'])]
    public function create(Request $request, #[CurrentUser] User $user): Response
    {
        $team = new Team();
        $form = $this->createForm(TeamFormType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // The creator becomes the owner, otherwise nobody could manage the new team
            $this->entityManager->persist($team);
            $this->entityManager->persist($this->createMembership($team, $user, teamRolesEnum::ROLE_OWNER));
            $this->entityManager->flush();
            $this->addFlash('success', 'L\'équipe a été créée.');

            return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
        }

        return $this->render('team/create.html.twig', [
            'teamForm' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_team_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TeamVoter::VIEW, 'team')]
    public function show(Team $team, #[CurrentUser] User $user): Response
    {
        $memberForm = $this->createForm(TeamMemberFormType::class, null, [
            'action' => $this->generateUrl('app_team_member_add', ['id' => $team->getId()]),
        ]);

        return $this->render('team/show.html.twig', [
            'team' => $team,
            'myMembership' => $this->belongToRepository->findMembership($user, $team),
            'memberForm' => $memberForm,
            'roleLabels' => teamRolesEnum::labels(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_team_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TeamVoter::EDIT, 'team')]
    public function edit(Team $team, Request $request): Response
    {
        $form = $this->createForm(TeamFormType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'L\'équipe a été modifiée.');

            return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
        }

        return $this->render('team/edit.html.twig', [
            'team' => $team,
            'teamForm' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_team_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    public function delete(Team $team, Request $request): Response
    {
        $this->denyAccessUnlessCsrfTokenValid('delete-team-'.$team->getId(), $request);

        foreach ($team->getHunts()->toArray() as $hunt) {
            $team->removeHunt($hunt);
        }
        foreach ($team->getMessages()->toArray() as $message) {
            $this->entityManager->remove($message);
        }
        foreach ($team->getBelongTos()->toArray() as $membership) {
            $this->entityManager->remove($membership);
        }
        $this->entityManager->remove($team);
        $this->entityManager->flush();
        $this->addFlash('success', 'L\'équipe a été supprimée.');

        return $this->redirectToRoute('app_team');
    }

    #[Route('/{id}/leave', name: 'app_team_leave', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function leave(Team $team, Request $request, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessCsrfTokenValid('leave-team-'.$team->getId(), $request);

        $membership = $this->belongToRepository->findMembership($user, $team);
        if (null === $membership) {
            throw $this->createNotFoundException('You are not a member of this team.');
        }
        if ($this->isLastOwner($membership, $team)) {
            $this->addFlash('error', 'Vous êtes le dernier propriétaire : nommez un autre propriétaire ou supprimez l\'équipe.');

            return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
        }

        $this->removeMembership($membership);
        $this->addFlash('success', 'Vous avez quitté l\'équipe '.$team->getTeamName().'.');

        return $this->redirectToRoute('app_team');
    }

    #[Route('/{id}/members', name: 'app_team_member_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    public function addMember(Team $team, Request $request, UserRepository $userRepository): Response
    {
        $form = $this->createForm(TeamMemberFormType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }

            return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
        }

        $identifier = trim((string) $form->get('member')->getData());
        /** @var teamRolesEnum $role */
        $role = $form->get('teamRole')->getData();
        $newMember = $userRepository->loadUserByIdentifier($identifier);

        if (null === $newMember) {
            $this->addFlash('error', 'Aucun utilisateur ne correspond à « '.$identifier.' ».');
        } elseif (!$this->isDesigner($newMember)) {
            $this->addFlash('error', $newMember->getUserNickname().' n\'est pas concepteur : seuls les concepteurs peuvent rejoindre une équipe.');
        } elseif (null !== $this->belongToRepository->findMembership($newMember, $team)) {
            $this->addFlash('error', $newMember->getUserNickname().' fait déjà partie de l\'équipe.');
        } else {
            $this->entityManager->persist($this->createMembership($team, $newMember, $role));
            $this->entityManager->flush();
            $this->addFlash('success', $newMember->getUserNickname().' a été ajouté à l\'équipe.');
        }

        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }

    #[Route('/{id}/members/{memberId}/role', name: 'app_team_member_role', requirements: ['id' => '\d+', 'memberId' => '\d+'], methods: ['POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    public function changeMemberRole(Team $team, #[MapEntity(id: 'memberId')] BelongTo $membership, Request $request): Response
    {
        $this->denyUnlessMembershipOfTeam($membership, $team);
        $this->denyAccessUnlessCsrfTokenValid('team-member-role-'.$membership->getId(), $request);

        $role = teamRolesEnum::tryFrom($request->getPayload()->getString('teamRole'));
        if (null === $role) {
            $this->addFlash('error', 'Ce rôle n\'existe pas.');
        } elseif (teamRolesEnum::ROLE_OWNER !== $role && $this->isLastOwner($membership, $team)) {
            $this->addFlash('error', 'L\'équipe doit garder au moins un propriétaire.');
        } else {
            $membership->setTeamRole($role);
            $this->entityManager->flush();
            $this->addFlash('success', $membership->getUserRelation()?->getUserNickname().' est maintenant '.mb_strtolower($role->label()).'.');
        }

        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }

    #[Route('/{id}/members/{memberId}/remove', name: 'app_team_member_remove', requirements: ['id' => '\d+', 'memberId' => '\d+'], methods: ['POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    public function removeMember(Team $team, #[MapEntity(id: 'memberId')] BelongTo $membership, Request $request): Response
    {
        $this->denyUnlessMembershipOfTeam($membership, $team);
        $this->denyAccessUnlessCsrfTokenValid('team-member-remove-'.$membership->getId(), $request);

        if ($this->isLastOwner($membership, $team)) {
            $this->addFlash('error', 'L\'équipe doit garder au moins un propriétaire.');
        } else {
            $nickname = $membership->getUserRelation()?->getUserNickname();
            $this->removeMembership($membership);
            $this->addFlash('success', $nickname.' a été retiré de l\'équipe.');
        }

        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }

    private function createMembership(Team $team, User $user, teamRolesEnum $role): BelongTo
    {
        $now = new \DateTimeImmutable();
        $membership = new BelongTo();
        $membership->setTeamRole($role);
        $membership->setJoinedAt($now);
        $membership->setLastReadAt($now);
        $team->addBelongTo($membership);
        $user->addBelongTo($membership);

        return $membership;
    }

    private function removeMembership(BelongTo $membership): void
    {
        $membership->getTeam()?->removeBelongTo($membership);
        $membership->getUserRelation()?->removeBelongTo($membership);
        $this->entityManager->remove($membership);
        $this->entityManager->flush();
    }

    private function isLastOwner(BelongTo $membership, Team $team): bool
    {
        return teamRolesEnum::ROLE_OWNER->value === $membership->getTeamRole()
            && $this->belongToRepository->countOwners($team) <= 1;
    }

    private function isDesigner(User $user): bool
    {
        return \in_array($user->getRole(), [rolesEnum::ROLE_DESIGNER->value, rolesEnum::ROLE_ADMIN->value], true);
    }

    private function denyUnlessMembershipOfTeam(BelongTo $membership, Team $team): void
    {
        if ($membership->getTeam()?->getId() !== $team->getId()) {
            throw $this->createNotFoundException('This member is not part of this team.');
        }
    }

    private function denyAccessUnlessCsrfTokenValid(string $tokenId, Request $request): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
