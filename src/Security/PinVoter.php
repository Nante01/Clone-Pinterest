<?php

namespace App\Security;

use App\Entity\Pin;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Seul l'auteur d'une épingle peut la modifier ou la supprimer.
 *
 * @extends Voter<string, Pin>
 */
final class PinVoter extends Voter
{
    public const EDIT = 'PIN_EDIT';
    public const DELETE = 'PIN_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::DELETE], true) && $subject instanceof Pin;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getAuthor()?->getId() === $user->getId();
    }
}
