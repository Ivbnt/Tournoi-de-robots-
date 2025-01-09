<?php

namespace App\Form;

use App\Entity\Member;
use App\Entity\Team;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TeamRegistrationForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('teamName', TextType::class, [
                'label' => 'Team Name',
            ])
            ->add('members', CollectionType::class, [
                'entry_type' => MemberType::class, // Utilise le formulaire MemberType
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false, // Important pour Doctrine
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Team::class,
        ]);
    }
}
