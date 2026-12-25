<?php

namespace App\Security;

use App\Entity\Page;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Les pages légales sont réservées à l'administrateur.
 *
 * @extends Voter<self::EDIT, Page|null>
 */
final class PageVoter extends Voter
{
    public const EDIT = 'EDIT_PAGE';

    public function __construct(private readonly Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::EDIT === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $this->security->isGranted(User::ROLE_ADMIN) || ($this->security->isGranted(User::ROLE_ARTISAN) && !($subject instanceof Page && $subject->key->isLegal()));
    }
}
