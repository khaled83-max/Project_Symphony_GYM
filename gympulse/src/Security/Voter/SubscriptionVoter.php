<?php

namespace App\Security\Voter;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class SubscriptionVoter extends Voter
{
    public const SUBSCRIPTION_VIEW = 'VIEW';
    public const SUBSCRIPTION_CANCEL = 'CANCEL';

    private string $attribute;
    private Subscription $subject;

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, [self::SUBSCRIPTION_VIEW, self::SUBSCRIPTION_CANCEL], true)) {
            return false;
        }

        if (!$subject instanceof Subscription) {
            return false;
        }

        $this->attribute = $attribute;
        $this->subject = $subject;

        return true;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof \App\Entity\User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        if ($subject->getUser()?->getId() !== $user->getId()) {
            return false;
        }

        return match ($attribute) {
            self::SUBSCRIPTION_VIEW => true,
            self::SUBSCRIPTION_CANCEL => $subject->getStatus() !== SubscriptionStatus::CANCELLED,
            default => false,
        };
    }
}
