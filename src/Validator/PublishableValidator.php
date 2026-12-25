<?php

namespace App\Validator;

use App\Content\PublicationChecker;
use App\Entity\City;
use App\Entity\Project;
use App\Entity\Trade;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/** Refuse la publication d'un contenu incomplet ; un brouillon s'enregistre toujours. */
final class PublishableValidator extends ConstraintValidator
{
    public function __construct(private readonly PublicationChecker $checker)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($value instanceof Trade || $value instanceof City || $value instanceof Project) || !$value->published) {
            return;
        }
        foreach ($this->checker->problems($value) as $problem) {
            $this->context->buildViolation($problem)->atPath('published')->addViolation();
        }
    }
}
