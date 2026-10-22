<?php

namespace App\Controller;

use App\Entity\BeFriend;
use App\Enum\friendshipStatusEnum;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
final class BeFriendController extends AbstractController
{
    public function accept(BeFriend $data): BeFriend
    {
        if (null !== $data->getRespondedAt()) {
            throw new BadRequestHttpException('Cette demande d\'ami a déjà été traitée.');
        }
        $data->setFriendshipStatus(friendshipStatusEnum::ACCEPTED);
        $data->setRespondedAt(new \DateTimeImmutable());

        return $data;
    }

    public function decline(BeFriend $data): BeFriend
    {
        if (null !== $data->getRespondedAt()) {
            throw new BadRequestHttpException('Cette demande d\'ami a déjà été traitée.');
        }
        $data->setFriendshipStatus(friendshipStatusEnum::REFUSED);
        $data->setRespondedAt(new \DateTimeImmutable());

        return $data;
    }
}
