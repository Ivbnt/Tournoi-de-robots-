<?php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use App\Entity\Tree;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Entity\Tournament;



class TreeForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tournament', EntityType::class, [
                'class' => Tournament::class,
                'choice_label' => 'tournamentName', // Affiche le nom du tournoi
                'placeholder' => 'Sélectionnez un tournoi',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Choisir',
            ]);
    }
}