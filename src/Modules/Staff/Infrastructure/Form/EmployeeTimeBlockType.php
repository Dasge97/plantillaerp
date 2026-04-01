<?php

namespace App\Modules\Staff\Infrastructure\Form;

use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Enum\EmployeeTimeBlockType as BlockType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

final class EmployeeTimeBlockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('employee', EntityType::class, [
                'label' => 'Empleado',
                'class' => Employee::class,
                'choices' => $options['employees'],
                'choice_label' => 'name',
                'constraints' => [new NotNull()],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Tipo',
                'choices' => [
                    'Ausencia' => BlockType::ABSENCE,
                    'Pausa' => BlockType::BREAK,
                    'Bloqueo' => BlockType::BLOCKED,
                ],
            ])
            ->add('label', TextType::class, [
                'label' => 'Titulo',
                'constraints' => [new NotBlank(), new Length(max: 120)],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notas',
                'required' => false,
            ])
            ->add('startDateTime', DateTimeType::class, [
                'label' => 'Inicio',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new NotNull()],
            ])
            ->add('endDateTime', DateTimeType::class, [
                'label' => 'Fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new NotNull()],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmployeeTimeBlockFormData::class,
            'employees' => [],
        ]);

        $resolver->setAllowedTypes('employees', 'array');
    }
}
