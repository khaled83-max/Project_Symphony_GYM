<?php

namespace App\Security\Voter;

use App\Entity\CalorieLog;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class CalorieLogVoter extends Voter
{
    public const VIEW = 'CALORIE_LOG_VIEW';
    public const EDIT = 'CALORIE_LOG_EDIT';
    public const DELETE = 'CALORIE_LOG_DELETE';

    public function __construct(private readonly AccessDecisionManagerInterface $decisions)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof CalorieLog && in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && (
            ($user->getId() !== null && $subject->getUser()?->getId() === $user->getId())
            || $this->decisions->decide($token, ['ROLE_ADMIN'])
        );
    }
}
