<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use App\Repository\TournamentRepository;

class ArbreForm extends AbstractType
{
    private $tournamentRepository;

    public function __construct(TournamentRepository $tournamentRepository)
    {
        $this->tournamentRepository = $tournamentRepository;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $tournaments = $this->tournamentRepository->findAll();
        $choices = [];
        foreach ($tournaments as $tournament) {
            $choices[$tournament->getTournamentName()] = $tournament->getId();
        }

        $builder
            ->add('profondeur', IntegerType::class, [
                'label' => 'Profondeur de l\'arbre',
                'attr' => [
                    'min' => 1,
                    'max' => 5,
                    'class' => 'bg-gray-700 border border-gray-600 rounded-lg p-2 text-white'
                ],
            ])
            ->add('championnat', ChoiceType::class, [
                'label' => 'Championnat',
                'choices' => $choices,
                'attr' => [
                    'class' => 'bg-gray-700 border border-gray-600 rounded-lg p-2 text-white'
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Générer l\'arbre',
                'attr' => [
                    'class' => 'w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg transition duration-200'
                ],
            ])
            ->add('delete', SubmitType::class, [
                'label' => 'Supprimer l\'arbre',
                'attr' => [
                    'class' => 'w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition duration-200'
                ],
            ])
            ->add('adjuste', SubmitType::class, [
                'label' => 'Ajuster l\'arbre',
                'attr' => [
                    'class' => 'w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition duration-200'
                ],
            ])
            ->add('next', SubmitType::class, [
                'label' => 'Next l\'arbre',
                'attr' => [
                    'class' => 'w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition duration-200'
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}